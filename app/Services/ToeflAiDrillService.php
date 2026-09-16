<?php

namespace App\Services;

use App\Models\ToeflQuestion;
use App\Models\ToeflSkill;
use App\Models\User;
use Exception;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ToeflAiDrillService
{
    /**
     * Discover locally installed models on the Ollama host.
     */
    public function discoverOllamaModels(string $host = 'http://localhost:11434'): array
    {
        try {
            $response = Http::timeout(2)->get(rtrim($host, '/') . '/api/tags');

            if ($response->successful()) {
                $data = $response->json();
                $models = collect($data['models'] ?? [])->map(function ($m) {
                    $sizeGb = isset($m['size']) ? round($m['size'] / (1024 * 1024 * 1024), 2) . ' GB' : 'N/A';
                    return [
                        'name' => $m['name'],
                        'size' => $sizeGb,
                        'modified_at' => $m['modified_at'] ?? null,
                    ];
                })->values()->toArray();

                return [
                    'status' => 'connected',
                    'host' => $host,
                    'models' => $models,
                    'count' => count($models),
                ];
            }

            return [
                'status' => 'error',
                'host' => $host,
                'models' => [],
                'message' => 'Ollama HTTP status: ' . $response->status(),
            ];
        } catch (Exception $e) {
            return [
                'status' => 'disconnected',
                'host' => $host,
                'models' => [],
                'message' => 'Tidak dapat terhubung ke Ollama (' . $e->getMessage() . ').',
            ];
        }
    }

    /**
     * Detect availability of all supported AI providers based on environment and network status.
     */
    public function detectAvailableProviders(string $ollamaHost = 'http://localhost:11434'): array
    {
        $providers = [];

        // 1. Ollama (Local)
        $ollamaStatus = $this->discoverOllamaModels($ollamaHost);
        $ollamaOnline = ($ollamaStatus['status'] === 'connected');
        $ollamaDefaultModel = env('OLLAMA_MODEL', 'qwen2.5:7b');
        if ($ollamaOnline && !empty($ollamaStatus['models'])) {
            $modelNames = array_column($ollamaStatus['models'], 'name');
            if (!in_array($ollamaDefaultModel, $modelNames)) {
                $ollamaDefaultModel = $modelNames[0];
            }
        }
        $providers['ollama'] = [
            'key' => 'ollama',
            'name' => 'Ollama (Local LLM)',
            'available' => $ollamaOnline,
            'default_model' => $ollamaDefaultModel,
            'description' => $ollamaOnline
                ? "Online ({$ollamaStatus['count']} model terdeteksi di {$ollamaHost})"
                : 'Offline (Server Ollama tidak terdeteksi di ' . $ollamaHost . ')',
            'models' => $ollamaStatus['models'] ?? [],
        ];

        // 2. Google Gemini
        $geminiKey = env('GEMINI_API_KEY') ?: env('GOOGLE_API_KEY');
        $providers['gemini'] = [
            'key' => 'gemini',
            'name' => 'Google Gemini (Official API)',
            'available' => !empty($geminiKey),
            'default_model' => env('GEMINI_MODEL', 'gemini-1.5-flash'),
            'description' => !empty($geminiKey) ? 'Configured (GEMINI_API_KEY aktif)' : 'Belum diatur (GEMINI_API_KEY kosong di .env)',
        ];

        // 3. OpenAI
        $openaiKey = env('OPENAI_API_KEY');
        $providers['openai'] = [
            'key' => 'openai',
            'name' => 'OpenAI (GPT-4o / GPT-4o-mini)',
            'available' => !empty($openaiKey),
            'default_model' => env('OPENAI_MODEL', 'gpt-4o-mini'),
            'description' => !empty($openaiKey) ? 'Configured (OPENAI_API_KEY aktif)' : 'Belum diatur (OPENAI_API_KEY kosong di .env)',
        ];

        // 4. Groq
        $groqKey = env('GROQ_API_KEY');
        $providers['groq'] = [
            'key' => 'groq',
            'name' => 'Groq (Ultra-fast Cloud Llama / Mixtral)',
            'available' => !empty($groqKey),
            'default_model' => env('GROQ_MODEL', 'llama-3.3-70b-versatile'),
            'description' => !empty($groqKey) ? 'Configured (GROQ_API_KEY aktif)' : 'Belum diatur (GROQ_API_KEY kosong di .env)',
        ];

        // 5. OpenRouter
        $openrouterKey = env('OPENROUTER_API_KEY');
        $providers['openrouter'] = [
            'key' => 'openrouter',
            'name' => 'OpenRouter (Multi-model Gateway)',
            'available' => !empty($openrouterKey),
            'default_model' => env('OPENROUTER_MODEL', 'meta-llama/llama-3.1-8b-instruct'),
            'description' => !empty($openrouterKey) ? 'Configured (OPENROUTER_API_KEY aktif)' : 'Belum diatur (OPENROUTER_API_KEY kosong di .env)',
        ];

        // 6. Mock / Demo
        $providers['mock'] = [
            'key' => 'mock',
            'name' => 'Mock Generator (Offline Testing / Tanpa API Key)',
            'available' => true,
            'default_model' => 'mock-synthesizer',
            'description' => 'Selalu Aktif (Menggunakan bank template & silabus referensi lokal)',
        ];

        return $providers;
    }

    /**
     * Generate authentic TOEFL Structure practice questions across multiple AI providers.
     */
    public function generateQuestions(array $params, ?User $user = null): array
    {
        $provider = strtolower($params['provider'] ?? 'ollama');
        $host = rtrim($params['host'] ?? env('OLLAMA_HOST', 'http://localhost:11434'), '/');
        $count = max(1, (int) ($params['count'] ?? 5));
        $saveToDb = !isset($params['save_to_db']) || (bool) $params['save_to_db'];

        $skillId = !empty($params['skill_id']) ? (int) $params['skill_id'] : null;
        $moduleCode = !empty($params['module_code']) && $params['module_code'] !== 'all' ? $params['module_code'] : null;
        $clusterId = !empty($params['cluster_id']) && $params['cluster_id'] !== 'all' ? (int) $params['cluster_id'] : null;
        $partType = $params['part_type'] ?? 'all'; // all, part_a, part_b
        $difficulty = $params['difficulty'] ?? 'standard'; // standard, advanced

        $targetSkill = null;
        if ($skillId) {
            $targetSkill = ToeflSkill::find($skillId);
        } elseif ($moduleCode) {
            $targetSkill = ToeflSkill::where('module_code', $moduleCode)->first();
        }

        $systemPrompt = $this->buildPedagogicalPrompt($count, $targetSkill, [
            'cluster_id' => $clusterId,
            'module_code' => $moduleCode,
            'part_type' => $partType,
            'difficulty' => $difficulty,
            'batch_index' => $params['batch_index'] ?? 0,
            'domain_index' => $params['domain_index'] ?? null,
            'attempt' => $params['attempt'] ?? 1,
            'previous_output' => $params['previous_output'] ?? null,
            'rejection_reason' => $params['rejection_reason'] ?? null,
        ]);

        $rawQuestions = [];
        $modelName = $params['model'] ?? null;
        $callOptions = [
            'attempt' => $params['attempt'] ?? 1,
            'batch_index' => $params['batch_index'] ?? 0,
        ];

        switch ($provider) {
            case 'ollama':
                $modelName = $modelName ?: env('OLLAMA_MODEL', 'qwen2.5:7b');
                $rawQuestions = $this->callOllama($host, $modelName, $systemPrompt, $callOptions);
                break;

            case 'gemini':
                $modelName = $modelName ?: env('GEMINI_MODEL', 'gemini-1.5-flash');
                $apiKey = $params['api_key'] ?? env('GEMINI_API_KEY') ?: env('GOOGLE_API_KEY');
                $rawQuestions = $this->callGemini($modelName, $apiKey, $systemPrompt, $callOptions);
                break;

            case 'openai':
                $modelName = $modelName ?: env('OPENAI_MODEL', 'gpt-4o-mini');
                $apiKey = $params['api_key'] ?? env('OPENAI_API_KEY');
                $rawQuestions = $this->callOpenAiCompatible('openai', 'https://api.openai.com/v1', $modelName, $apiKey, $systemPrompt, $callOptions);
                break;

            case 'groq':
                $modelName = $modelName ?: env('GROQ_MODEL', 'llama-3.3-70b-versatile');
                $apiKey = $params['api_key'] ?? env('GROQ_API_KEY');
                $rawQuestions = $this->callOpenAiCompatible('groq', 'https://api.groq.com/openai/v1', $modelName, $apiKey, $systemPrompt, $callOptions);
                break;

            case 'openrouter':
                $modelName = $modelName ?: env('OPENROUTER_MODEL', 'meta-llama/llama-3.1-8b-instruct');
                $apiKey = $params['api_key'] ?? env('OPENROUTER_API_KEY');
                $rawQuestions = $this->callOpenAiCompatible('openrouter', 'https://openrouter.ai/api/v1', $modelName, $apiKey, $systemPrompt, $callOptions);
                break;

            case 'mock':
                $modelName = 'mock-synthesizer';
                $rawQuestions = $this->generateMockQuestions($count, $targetSkill, [
                    'cluster_id' => $clusterId,
                    'part_type' => $partType,
                ]);
                break;

            default:
                throw new Exception("Provider '{$provider}' belum didukung.");
        }

        return $this->processAndStoreQuestions(
            $rawQuestions,
            $provider,
            $modelName,
            $targetSkill,
            $user,
            $saveToDb,
            $clusterId,
            $moduleCode,
            $partType,
            $count
        );
    }

    /**
     * Get single module theory definition from toefl_theory_structure.json.
     */
    protected function getModuleTheory(string $moduleCode): ?array
    {
        $theoryPath = base_path('data/toefl_theory_structure.json');
        if (File::exists($theoryPath)) {
            $data = json_decode(File::get($theoryPath), true);
            foreach ($data['clusters'] ?? [] as $cluster) {
                foreach ($cluster['modules'] ?? [] as $m) {
                    if (($m['code'] ?? '') === $moduleCode) {
                        $m['cluster_id'] = $cluster['id'] ?? 1;
                        $m['cluster_title'] = $cluster['title'] ?? '';
                        return $m;
                    }
                }
            }
        }
        return null;
    }

    /**
     * Retrieve dynamic benchmark practice exemplars from JSON/Database for a target module/cluster.
     */
    public function getDynamicExemplars(?int $clusterId, ?string $moduleCode = null): array
    {
        $practiceFile = base_path('data/toefl_practice_structure.json');
        $pool = [];

        if (File::exists($practiceFile)) {
            $data = json_decode(File::get($practiceFile), true);
            $pool = $data['questions'] ?? [];
        }

        $partAExemplar = null;
        $partBExemplar = null;

        if ($moduleCode) {
            $matching = array_filter($pool, fn($q) => ($q['module_code'] ?? '') === $moduleCode);
        } elseif ($clusterId) {
            $matching = array_filter($pool, fn($q) => ((int) ($q['cluster_id'] ?? 0)) === (int) $clusterId);
        } else {
            $matching = $pool;
        }

        foreach ($matching as $q) {
            $type = $q['type'] ?? 'part_a';
            $formatted = json_encode([
                'type' => $type,
                'cluster_id' => $q['cluster_id'] ?? $clusterId ?? 1,
                'module_code' => $q['module_code'] ?? $moduleCode ?? 'MOD-1.1',
                'sentence' => $q['sentence'],
                'options' => $q['options'] ?? [],
                'correct_answer' => $q['correct'] ?? $q['correct_answer'] ?? 'A',
                'trap_type' => $q['trap_type'] ?? 'TOEFL Grammar Trap',
                'explanation' => $q['explanation'] ?? '',
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            if ($type === 'part_a' && !$partAExemplar) {
                $partAExemplar = $formatted;
            } elseif ($type === 'part_b' && !$partBExemplar) {
                $partBExemplar = $formatted;
            }

            if ($partAExemplar && $partBExemplar) {
                break;
            }
        }

        if (!$partAExemplar || !$partBExemplar) {
            [$staticA, $staticB] = $this->getExemplarsForCluster($clusterId);
            $partAExemplar = $partAExemplar ?: $staticA;
            $partBExemplar = $partBExemplar ?: $staticB;
        }

        return [$partAExemplar, $partBExemplar];
    }

    protected static array $seenSentences = [];
    protected string $lastRawOutput = '';
    protected array $lastDiscardedReasons = [];

    public function getLastRawOutput(): string
    {
        return $this->lastRawOutput;
    }

    public function getLastDiscardedReasons(): array
    {
        return $this->lastDiscardedReasons;
    }

    protected array $academicDomains = [
        [
            'name' => 'Astrophysics & Space Science',
            'terms' => 'astronomers, radio telescopes, exoplanets, cosmic microwave background, stellar nucleosynthesis, pulsars',
        ],
        [
            'name' => 'Macroeconomics & Financial History',
            'terms' => 'economists, central bank monetary policy, inflation indices, trade tariffs, fiscal stimulus, exchange rate volatility',
        ],
        [
            'name' => 'Linguistics & Historical Phonetics',
            'terms' => 'linguists, dialectal shifts, syntactic structures, phonetic transcriptions, proto-Indo-European etymology',
        ],
        [
            'name' => 'Biochemistry & Molecular Genetics',
            'terms' => 'biochemists, enzyme catalysts, peptide chains, gene sequencing, cellular respiration, protein folding',
        ],
        [
            'name' => 'Paleoclimatology & Structural Geology',
            'terms' => 'geologists, tectonic fault lines, ice core samples, sedimentary strata, paleomagnetism, continental drift',
        ],
        [
            'name' => 'Marine Archaeology & Oceanography',
            'terms' => 'oceanographers, bathymetric mapping, abyssal trenches, shipwreck artifacts, hydrothermal plumes, coral reef ecology',
        ],
        [
            'name' => 'Organic Chemistry & Polymer Science',
            'terms' => 'chemists, synthetic polymers, catalytic hydrogenation, molecular bonds, mass spectrometry, hydrocarbon chains',
        ],
        [
            'name' => 'Anthropology & Human Migration',
            'terms' => 'anthropologists, hominid skeletal remains, radiocarbon dating, migratory pathways, Neolithic settlements',
        ],
        [
            'name' => 'Botany & Environmental Ecology',
            'terms' => 'ecologists, photosynthetic efficiency, endemic flora, ecosystem resilience, mycorrhizal networks, canopy dynamics',
        ],
        [
            'name' => 'Quantum Physics & Nanotechnology',
            'terms' => 'physicists, quantum entanglement, semiconductor wafers, superconductivity, subatomic particle accelerators',
        ],
    ];

    public function getAcademicDomain(int $index): array
    {
        return $this->academicDomains[$index % count($this->academicDomains)];
    }

    /**
     * Build authentic ETS TOEFL ITP prompt with few-shot exemplars and strict linguistic rules.
     */
    public function buildPedagogicalPrompt(int $count, ?ToeflSkill $targetSkill, array $options = []): string
    {
        $partType = $options['part_type'] ?? 'all';
        $clusterId = $options['cluster_id'] ?? ($targetSkill?->cluster_id);
        $moduleCode = $options['module_code'] ?? ($targetSkill?->module_code);
        $difficulty = $options['difficulty'] ?? 'standard';
        $batchIndex = (int) ($options['batch_index'] ?? rand(0, 9));
        $attempt = (int) ($options['attempt'] ?? 1);
        $previousOutput = $options['previous_output'] ?? null;
        $rejectionReason = $options['rejection_reason'] ?? null;

        if (isset($options['domain_index'])) {
            $domain = $this->getAcademicDomain((int) $options['domain_index']);
        } else {
            $offset = ($partType === 'part_b') ? 5 : 0;
            $domain = $this->getAcademicDomain($batchIndex + $offset);
        }

        [$exemplarA, $exemplarB] = $this->getDynamicExemplars($clusterId, $moduleCode);

        $attemptNotice = '';
        if ($attempt > 1) {
            $attemptNotice = "RETRY NOTICE (Attempt {$attempt}): Previous attempt failed format validation. Ensure Part A has a clear '_______' blank, Part B has 4 '{word} (A)..(D)' marked segments, and sentence contexts are strictly unique.\n";
        }

        $selfCorrectionBlock = '';
        if (!empty($previousOutput)) {
            $snippet = mb_substr(trim($previousOutput), 0, 2500);
            $selfCorrectionBlock = <<<TXT
======================================================================
CRITICAL REVISION & SELF-CORRECTION DIRECTIVE (RETRY ATTEMPT {$attempt}):
Your previous output failed validation checks.

PREVIOUS FAILED OUTPUT SNIPPET:
"""
{$snippet}
"""

REASON FOR REJECTION:
{$rejectionReason}

MANDATORY CORRECTION INSTRUCTIONS:
1. Carefully analyze the previous output snippet and detailed rejection reason above.
2. DO NOT repeat the exact same sentence, grammar pattern, or formatting mistake.
3. If a question was rejected, construct completely NEW, authentic ETS questions.
4. Ensure ALL Part A questions contain a clear '_______' blank.
5. Ensure ALL Part B questions contain EXACTLY 4 marked segments '{word} (A)', '{word} (B)', '{word} (C)', '{word} (D)' with exactly 1 grammatical error.
======================================================================
TXT;
        }

        $domainInstruction = <<<TXT
MANDATORY ACADEMIC DOMAIN ASSIGNMENT (STRICT DIVERSITY RULE):
- Target Field for this batch: {$domain['name']}
- Required Vocabulary & Context to Use: {$domain['terms']}
{$attemptNotice}- STRICT PROHIBITION: DO NOT use repetitive subjects from other domains (e.g., do NOT use generic 'paleontologists' or 'trilobites' unless assigned to that field). All {$count} questions MUST be set strictly in {$domain['name']}.
TXT;

        if (!empty($selfCorrectionBlock)) {
            $domainInstruction = $selfCorrectionBlock . "\n\n" . $domainInstruction;
        }

        if ($targetSkill || !empty($moduleCode)) {
            $modCode = $moduleCode ?: $targetSkill->module_code;
            $modTheory = $this->getModuleTheory($modCode);

            $title = $modTheory['title'] ?? $targetSkill?->title ?? $modCode;
            $subtitle = $modTheory['subtitle'] ?? $targetSkill?->subtitle ?? '';
            $formula = $modTheory['formula'] ?? $targetSkill?->formula ?? '';
            $trap = $modTheory['trap'] ?? $targetSkill?->trap ?? '';
            $triggers = !empty($modTheory['triggers'])
                ? implode(', ', $modTheory['triggers'])
                : (is_array($targetSkill?->triggers) ? implode(', ', $targetSkill->triggers) : 'Standard ETS triggers');
            $elimination = $modTheory['elimination'] ?? 'Pilih opsi yang selaras dengan rumus grammar dan elminasi jebakan.';

            $examplesText = '';
            if (!empty($modTheory['examples'])) {
                foreach ($modTheory['examples'] as $idx => $ex) {
                    $num = $idx + 1;
                    $examplesText .= "  Theoretical Sample {$num}:\n";
                    $examplesText .= "    [SALAH] {$ex['wrong']}\n";
                    $examplesText .= "    [BENAR] {$ex['correct']}\n";
                    $examplesText .= "    [ANALISIS] {$ex['explanation']}\n";
                }
            }

            $partATarget = (int) floor($count / 2);
            $partBTarget = $count - $partATarget;

            if ($partType === 'part_a') {
                $partTypeDirective = "- Part Type: PART A ONLY (Sentence Completion with _______). All {$count} questions must be Part A.";
            } elseif ($partType === 'part_b') {
                $partTypeDirective = "- Part Type: PART B ONLY (Written Expression / Error Identification with 4 marked segments '{word} (A)', '{word} (B)', '{word} (C)', '{word} (D)'). All {$count} questions must be Part B.";
            } else {
                $partTypeDirective = "- Part Type: all (generate exactly {$partATarget} Part A and {$partBTarget} Part B questions)";
            }

            $focusInstructions = <<<TXT
CRITICAL SINGLE-MODULE DIRECTIVE:
You are assigned to construct questions strictly testing:
- Module Code: {$modCode}
- Title: {$title}
- Concept Subtitle: {$subtitle}
- Core Formula: {$formula}
- Key Trap to Test: {$trap}
- Key Triggers: {$triggers}
- Elimination Strategy: {$elimination}

{$domainInstruction}

REFERENCE THEORY SAMPLES (Study these structural patterns):
{$examplesText}
{$partTypeDirective}

STRICT PROHIBITION:
DO NOT generate questions about any other grammar topic. All questions must test {$modCode}.
======================================================================
TXT;
        } elseif ($clusterId) {
            $focusInstructions = $this->buildClusterFocusDirective((int) $clusterId, $partType, $count) . "\n\n" . $domainInstruction;
        } else {
            if ($partType === 'part_a') {
                $partADir = "All {$count} questions must be Part A (Sentence Completion with _______).";
            } elseif ($partType === 'part_b') {
                $partADir = "All {$count} questions must be Part B (Written Expression / Error Identification with {segment} (A)..(D)).";
            } else {
                $partACount = (int) floor($count / 2);
                $partBCount = $count - $partACount;
                $partADir = "Generate exactly {$partACount} Part A questions and {$partBCount} Part B questions.";
            }

            $focusInstructions = <<<TXT
MIXED EXAM DIRECTIVE:
You must generate {$count} questions with a diverse, balanced mix across the 6 ETS TOEFL ITP Clusters:
{$partADir}

{$domainInstruction}

MANDATORY CLUSTER COVERAGE (DO NOT repeat the same grammar topic!):
1. Klaster 1: Verb Mastery (MOD-1.1 Tenses, MOD-1.2 Passive, MOD-1.3 Modals, MOD-1.4 Causative, MOD-1.5 Subjunctive).
2. Klaster 2: Sentence Essentials (MOD-2.1 Missing S/V, MOD-2.2 Preposition Trap, MOD-2.3 Appositive, MOD-2.5 Subject-Verb Agreement).
3. Klaster 3: Advanced Clauses (MOD-3.1 Clause Math, MOD-3.2 Connector vs Preposition, MOD-3.3 Noun Clause, MOD-3.4 Adjective Clause).
4. Klaster 4: Inversions (MOD-4.1 Negative Adverb Inversion, MOD-4.2 Place Inversion, MOD-4.3 Conditional Inversion).
5. Klaster 5: Reduced Clauses (MOD-5.1 Reduced Relatives/Participles, MOD-5.2 Dangling Modifier).
6. Klaster 6: Parallelism & Word Forms (MOD-6.1 Parallel series, MOD-6.2 Paired Conjunctions, MOD-6.3 Word Form).
TXT;
        }

        $difficultyInstruction = ($difficulty === 'advanced')
            ? "DIFFICULTY: Advanced ETS Trap Level (Target Scaled Score 550 - 677). Use sophisticated academic vocabulary, intricate sentence architecture, and subtle distractors."
            : "DIFFICULTY: Standard ETS TOEFL ITP Level (Target Scaled Score 450 - 550). Clear, distinct grammatical markers with academic contexts.";

        if ($partType === 'part_a') {
            $exemplarsBlock = <<<TXT
FEW-SHOT GOLD STANDARD EXEMPLAR (Follow ONLY the format and structure of this benchmark):
Example (Part A Benchmark):
{$exemplarA}
TXT;
            $typeSchemaDesc = '"part_a"';
            $formatConstraints = <<<TXT
PART A FORMAT RULES (SENTENCE COMPLETION):
1. Sentence Blank: The "sentence" MUST contain EXACTLY ONE blank space represented as '_______' (7 underscores).
2. Options: The "options" array MUST contain 4 distinct grammatical choices (A, B, C, D) to complete the blank.
3. Trap Design: Distractors must include classic ETS traps (Double Subject, Double Verb without connector, Wrong Participle Voice, Preposition used where Conjunction needed).
4. Correct Answer: EXACTLY ONE option is grammatically correct.
TXT;
            $sentenceSchema = '"Astronomers have observed that the cosmic microwave background _______ crucial insights into early galaxy formation."';
            $optionsSchema = <<<TXT
        {"id": "A", "text": "provide"},
        {"id": "B", "text": "provides"},
        {"id": "C", "text": "providing"},
        {"id": "D", "text": "to provide"}
TXT;
        } elseif ($partType === 'part_b') {
            $exemplarsBlock = <<<TXT
FEW-SHOT GOLD STANDARD EXEMPLAR (Follow ONLY the format and structure of this benchmark):
Example (Part B Benchmark):
{$exemplarB}
TXT;
            $typeSchemaDesc = '"part_b"';
            $formatConstraints = <<<TXT
CRITICAL PART B FORMAT RULES (WRITTEN EXPRESSION - ERROR IDENTIFICATION):
1. MANDATORY MARKED SEGMENTS: The "sentence" string MUST contain EXACTLY FOUR marked segments formatted strictly as:
   {segment1} (A) ... {segment2} (B) ... {segment3} (C) ... {segment4} (D)
2. ABSOLUTE PROHIBITION: DO NOT omit curly braces '{ }'! Every option letter (A), (B), (C), (D) MUST be immediately preceded by a curly-braced word or phrase:
   - VALID: "The {first segment} (A) in the sentence {has} (B) several marked {segments} (C) that follow standard {rules} (D)."
   - INVALID: "The first segment (A) in the sentence has (B)..."
   - INVALID: "The [first segment] (A)..."
3. Options Synchronization: The "options" array MUST contain EXACTLY the 4 phrases from inside the curly braces:
   - "A": exact text inside {segment1}
   - "B": exact text inside {segment2}
   - "C": exact text inside {segment3}
   - "D": exact text inside {segment4}
4. Grammatical Flaw: EXACTLY ONE of the 4 segments MUST contain an intentional grammatical flaw testing the target grammar. The other 3 segments MUST be 100% correct.
5. In "explanation", analyze all 4 choices, explicitly marking the flawed choice as "(X) SALAH ──► [Koreksi yang benar] ...".
TXT;
            $sentenceSchema = '"The theoretical {physicists} (A) in the laboratory {was conducted} (B) extensive simulations on {quantum} (C) entanglement under {extreme} (D) conditions."';
            $optionsSchema = <<<TXT
        {"id": "A", "text": "physicists"},
        {"id": "B", "text": "was conducted"},
        {"id": "C", "text": "quantum"},
        {"id": "D", "text": "extreme"}
TXT;
        } else {
            $exemplarsBlock = <<<TXT
FEW-SHOT GOLD STANDARD EXEMPLARS (NOTE: Follow ONLY the format and structure of these benchmark examples. Your output questions MUST test the specific grammar requested in the DIRECTIVE above):
Example 1 (Part A Benchmark):
{$exemplarA}

Example 2 (Part B Benchmark):
{$exemplarB}
TXT;
            $typeSchemaDesc = '"part_a" or "part_b"';
            $formatConstraints = <<<TXT
PART A & PART B FORMAT RULES:
- Part A: Exactly ONE blank '_______'.
- Part B: Exactly 4 marked segments '{word} (A) ... {word} (B) ... {word} (C) ... {word} (D)' with exactly 1 grammatical error.
TXT;
            $sentenceSchema = '"The complete sentence string..."';
            $optionsSchema = <<<TXT
        {"id": "A", "text": "Option text A"},
        {"id": "B", "text": "Option text B"},
        {"id": "C", "text": "Option text C"},
        {"id": "D", "text": "Option text D"}
TXT;
        }

        return <<<EOT
You are an elite ETS TOEFL ITP test developer and English Linguistics Professor.
Your task is to generate {$count} authentic, challenging, high-yield Section 2: Structure & Written Expression multiple choice questions.

{$difficultyInstruction}

ACADEMIC DOMAIN CONSTRAINTS:
1. Sentence Contexts: Strictly set in the assigned Academic Discipline ({$domain['name']}). NEVER use casual everyday conversation or repeat past generic subjects.
2. Sentence Length & Complexity: 18 - 32 words per sentence with compound-complex academic syntax.
3. Explanation Language: Comprehensive, professional Indonesian explaining: (1) The specific grammar rule, and (2) An "Eliminasi / Analisis" breakdown for each choice.

{$formatConstraints}

{$focusInstructions}

{$exemplarsBlock}

OUTPUT FORMAT:
Return ONLY a valid JSON object matching this exact schema without markdown wrap or conversational intro:
{
  "questions": [
    {
      "type": {$typeSchemaDesc},
      "cluster_id": 1, 2, 3, 4, 5, or 6,
      "module_code": "MOD-X.Y",
      "sentence": {$sentenceSchema},
      "options": [
{$optionsSchema}
      ],
      "correct_answer": "A" or "B" or "C" or "D",
      "trap_type": "Name of the grammar trap",
      "explanation": "Penjelasan rinci tata bahasa dalam bahasa Indonesia beserta eliminasi opsi lainnya."
    }
  ]
}
EOT;
    }

    /**
     * Build detailed cluster syllabus and negative constraints based on toefl_theory_structure.json.
     */
    protected function buildClusterFocusDirective(int $clusterId, string $partType, int $count): string
    {
        $cluster = $this->getClusterTheory($clusterId);
        $clusterTitle = $cluster['title'] ?? "Klaster {$clusterId}";
        $modules = $cluster['modules'] ?? [];

        $modulesList = '';
        $allowedCodes = [];
        foreach ($modules as $m) {
            $code = $m['code'];
            $allowedCodes[] = $code;
            $formula = $m['formula'] ?? '-';
            $trap = $m['trap'] ?? '-';
            $triggers = !empty($m['triggers']) ? implode(', ', $m['triggers']) : '-';
            $modulesList .= "  - {$code}: {$m['title']} ({$m['subtitle']})\n";
            $modulesList .= "    Rumus/Formula: {$formula}\n";
            $modulesList .= "    Jebakan (Trap): {$trap}\n";
            $modulesList .= "    Triggers: {$triggers}\n";

            if (!empty($m['examples'])) {
                $ex = $m['examples'][0];
                $modulesList .= "    Contoh Referensi: [WRONG] {$ex['wrong']} | [CORRECT] {$ex['correct']}\n";
            }
            $modulesList .= "\n";
        }

        $allowedCodesStr = implode(', ', $allowedCodes);

        $negativeRule = match ($clusterId) {
            1 => "- DO NOT generate Inversion (Rarely/Never/Seldom/Scarcely at sentence beginning). Inversion belongs to Klaster 4!\n- DO NOT generate Paired Conjunctions (Both...and, Not only...but also). That belongs to Klaster 6!\n- DO NOT generate Dangling Modifiers or Reduced Relative Clauses. That belongs to Klaster 5!\n- You must ONLY test verb tenses, passive voice, modal auxiliaries, causatives, or subjunctive mood.",
            2 => "- DO NOT generate Inversion (Klaster 4) or Paired Conjunctions (Klaster 6)!\n- You must ONLY test sentence essentials: Missing Subject, Missing Verb, Objects of Prepositions, Appositives, Participles as Adjectives, and Subject-Verb Agreement.",
            3 => "- DO NOT generate Inversion (Klaster 4) or Causative Verbs (Klaster 1)!\n- You must ONLY test clauses: Clause Math (S+V connector), Connector vs Preposition (Although vs Despite), Noun Clauses (What/That), and Adjective Clauses (Who/Which/Whom).",
            4 => "- You must ONLY test Inversions: Negative Adverb Inversion (Rarely/Seldom + Aux + S + V), Place Inversion (Prepositional phrase + V + S), and Conditional Inversion (Had they known / Should you need).\n- DO NOT test basic tenses or paired conjunctions.",
            5 => "- You must ONLY test Reduced Clauses: Reduced Adjective Clauses (-ing active vs -ed passive) and Dangling/Misplaced Modifiers.\n- DO NOT test simple modal verbs or inversions.",
            6 => "- You must ONLY test Parallelism and Word Forms: Parallel series (A, B, and C), Correlative Conjunctions (Both...and, Either...or, Neither...nor, Not only...but also), and Word Form Traps (Adjective vs Adverb, Noun vs Verb).\n- DO NOT test Inversions or Verb Subjunctives.",
            default => "- Strictly adhere to the modules specified in this cluster.",
        };

        return <<<TXT
======================================================================
MANDATORY SYLLABUS DIRECTIVE FOR {$clusterTitle}:
You must generate {$count} questions testing ONLY the modules in this cluster!
Part format requirement: {$partType} (if 'all', balance Part A & Part B).

ALLOWED MODULES (Every question's module_code MUST be one of: {$allowedCodesStr}):
{$modulesList}
STRICT NEGATIVE CONSTRAINTS:
{$negativeRule}
======================================================================
TXT;
    }

    /**
     * Get cluster definition from toefl_theory_structure.json.
     */
    protected function getClusterTheory(int $clusterId): ?array
    {
        $theoryPath = base_path('data/toefl_theory_structure.json');
        if (File::exists($theoryPath)) {
            $data = json_decode(File::get($theoryPath), true);
            foreach ($data['clusters'] ?? [] as $cluster) {
                if ((int) ($cluster['id'] ?? 0) === $clusterId) {
                    return $cluster;
                }
            }
        }
        return null;
    }

    /**
     * Provide cluster-adaptive exemplars so LLMs do not copy irrelevant grammar patterns.
     */
    protected function getExemplarsForCluster(?int $clusterId, ?ToeflSkill $targetSkill = null): array
    {
        $effectiveCluster = $clusterId ?? ($targetSkill?->cluster_id ?? 0);

        if ($effectiveCluster === 1) {
            $exemplarA = <<<JSON
{
  "type": "part_a",
  "cluster_id": 1,
  "module_code": "MOD-1.5",
  "sentence": "The geological expedition committee demanded that each field researcher _______ a satellite distress beacon before entering the glacial zone.",
  "options": [
    {"id": "A", "text": "carries"},
    {"id": "B", "text": "carry"},
    {"id": "C", "text": "to carry"},
    {"id": "D", "text": "carried"}
  ],
  "correct_answer": "B",
  "trap_type": "Subjunctive Mood Trap",
  "explanation": "Kata kerja desakan 'demanded that' mewajibkan pemakaian Bare Infinitive (V1 murni) di klausa subjungtif, meskipun subjeknya tunggal ('each field researcher'). Opsi (B) 'carry' adalah bentuk kata kerja murni yang tepat.\\n\\nEliminasi:\\n- (A) salah karena menambahkan akhiran -s pada subjek subjungtif.\\n- (C) salah karena subjungtif tidak menggunakan to-infinitive.\\n- (D) salah karena menggunakan bentuk past tense."
}
JSON;

            $exemplarB = <<<JSON
{
  "type": "part_b",
  "cluster_id": 1,
  "module_code": "MOD-1.3",
  "sentence": "Graduate {students} (A) in the chemistry laboratory {must} (B) {to wear} (C) protective goggles during all chemical {experiments} (D).",
  "options": [
    {"id": "A", "text": "students"},
    {"id": "B", "text": "must"},
    {"id": "C", "text": "to wear"},
    {"id": "D", "text": "experiments"}
  ],
  "correct_answer": "C",
  "trap_type": "Modal Auxiliary Trap (To-Infinitive Misuse)",
  "explanation": "Kata kerja bantu modal ('must') wajib langsung diikuti oleh Bare Infinitive (V1 murni) tanpa partikel 'to'.\\n\\nAnalisis:\\n- (A) tepat sebagai plural noun subject.\\n- (B) tepat sebagai modal auxiliary.\\n- (C) SALAH ──► tertulis 'to wear' setelah 'must'; harus diperbaiki menjadi 'wear' (bare infinitive).\\n- (D) tepat sebagai plural noun complement."
}
JSON;
            return [$exemplarA, $exemplarB];
        }

        if ($effectiveCluster === 2) {
            $exemplarA = <<<JSON
{
  "type": "part_a",
  "cluster_id": 2,
  "module_code": "MOD-2.2",
  "sentence": "With a specialized high-powered electron microscope, _______ the crystalline structure of the newly discovered alloy.",
  "options": [
    {"id": "A", "text": "the metallurgist analyzed"},
    {"id": "B", "text": "analyzing carefully"},
    {"id": "C", "text": "the analysis of"},
    {"id": "D", "text": "was analyzed by"}
  ],
  "correct_answer": "A",
  "trap_type": "Objects of Prepositions & Missing Subject",
  "explanation": "Frasa pembuka diawali preposisi 'With...', sehingga 'electron microscope' adalah object of preposition, BUKAN subject kalimat. Kalimat ini belum memiliki Subject dan Verb. Opsi (A) melengkapi Subject ('the metallurgist') dan Main Verb ('analyzed').\\n\\nEliminasi:\\n- (B) hanya menambahkan participle tanpa subjek dan auxiliary.\\n- (C) hanya menambahkan noun phrase tanpa verb.\\n- (D) kata kerja pasif tanpa subjek."
}
JSON;

            $exemplarB = <<<JSON
{
  "type": "part_b",
  "cluster_id": 2,
  "module_code": "MOD-2.5",
  "sentence": "The {discovery} (A) of several ancient {manuscripts} (B) in the subterranean vault {were} (C) celebrated by {historians} (D).",
  "options": [
    {"id": "A", "text": "discovery"},
    {"id": "B", "text": "manuscripts"},
    {"id": "C", "text": "were"},
    {"id": "D", "text": "historians"}
  ],
  "correct_answer": "C",
  "trap_type": "Subject-Verb Agreement with Intervening Prepositional Phrase",
  "explanation": "Subjek utama kalimat adalah 'The discovery' (tunggal), sedangkan 'of several ancient manuscripts' adalah frasa preposisi pengganggu. Verb harus tunggal ('was celebrated'), bukan jamak ('were').\\n\\nAnalisis:\\n- (A) tepat sebagai head noun singular.\\n- (B) tepat sebagai objek preposisi 'of'.\\n- (C) SALAH ──► harus diganti menjadi 'was' agar selaras dengan subjek tunggal 'The discovery'.\\n- (D) tepat sebagai pelaku aksi pasif."
}
JSON;
            return [$exemplarA, $exemplarB];
        }

        // Default / Klaster 4 / Klaster Lainnya
        $exemplarA = <<<JSON
{
  "type": "part_a",
  "cluster_id": 4,
  "module_code": "MOD-4.1",
  "sentence": "Rarely _______ such extreme temperature fluctuations in this tropical archipelago.",
  "options": [
    {"id": "A", "text": "meteorologists record"},
    {"id": "B", "text": "do meteorologists record"},
    {"id": "C", "text": "meteorologists recording"},
    {"id": "D", "text": "have recorded meteorologists"}
  ],
  "correct_answer": "B",
  "trap_type": "Negative Expressions Inversion",
  "explanation": "Ketika kalimat diawali adverbia bernada negatif ('Rarely'), susunan klausa wajib mengalami inversi: Negative Adverb + Auxiliary (do) + Subject (meteorologists) + Verb 1 (record).\\n\\nEliminasi:\\n- (A) salah karena menggunakan susunan normal tanpa inversi.\\n- (C) salah karena 'recording' bukan kata kerja utama ber-tenses.\\n- (D) salah urutan penempatan auxiliary dan subject."
}
JSON;

            $exemplarB = <<<JSON
{
  "type": "part_b",
  "cluster_id": 6,
  "module_code": "MOD-6.2",
  "sentence": "The {scholarship committee} (A) evaluated {both} (B) the applicant's academic {credentials} (C) {as well as} (D) her leadership experience.",
  "options": [
    {"id": "A", "text": "scholarship committee"},
    {"id": "B", "text": "both"},
    {"id": "C", "text": "credentials"},
    {"id": "D", "text": "as well as"}
  ],
  "correct_answer": "D",
  "trap_type": "Paired Conjunction Trap",
  "explanation": "Kata hubung berpasangan untuk 'both' adalah 'and' (Both X and Y), BUKAN 'as well as'.\\n\\nAnalisis:\\n- (A) tepat sebagai noun phrase subject.\\n- (B) tepat sebagai correlative conjunction pembuka.\\n- (C) tepat sebagai plural noun object.\\n- (D) SALAH ──► harus diganti menjadi 'and' agar berpasangan serasi dengan 'both'."
}
JSON;

        return [$exemplarA, $exemplarB];
    }

    /**
     * Call Ollama local generate API and parse structured JSON.
     */
    protected function callOllama(string $host, string $model, string $prompt, array $options = []): array
    {
        $attempt = (int) ($options['attempt'] ?? 1);
        $temperature = min(0.75, 0.3 + ($attempt - 1) * 0.15);

        try {
            $response = Http::timeout(300)->post("{$host}/api/generate", [
                'model' => $model,
                'prompt' => $prompt,
                'format' => 'json',
                'stream' => false,
                'options' => [
                    'temperature' => $temperature,
                    'top_p' => 0.9,
                    'num_ctx' => 8192,
                    'num_predict' => 6000,
                    'seed' => rand(1, 999999),
                ],
            ]);

            if (!$response->successful()) {
                throw new Exception('Ollama error (' . $response->status() . '): ' . $response->body());
            }

            $rawOutput = $response->json('response') ?? '';
            $this->lastRawOutput = $rawOutput;
            return $this->parseJsonQuestions($rawOutput);
        } catch (Exception $e) {
            Log::error('Ollama TOEFL generation failed: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Call Google Gemini API and parse structured JSON.
     */
    protected function callGemini(string $model, ?string $apiKey, string $prompt, array $options = []): array
    {
        if (empty($apiKey)) {
            throw new Exception("GEMINI_API_KEY tidak ditemukan di environment atau .env.");
        }

        $attempt = (int) ($options['attempt'] ?? 1);
        $temperature = min(0.75, 0.3 + ($attempt - 1) * 0.15);
        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}";

        try {
            $response = Http::timeout(120)->post($url, [
                'contents' => [
                    [
                        'parts' => [
                            ['text' => $prompt],
                        ],
                    ],
                ],
                'generationConfig' => [
                    'responseMimeType' => 'application/json',
                    'temperature' => $temperature,
                ],
            ]);

            if (!$response->successful()) {
                throw new Exception('Gemini API error (' . $response->status() . '): ' . $response->body());
            }

            $data = $response->json();
            $rawOutput = $data['candidates'][0]['content']['parts'][0]['text'] ?? '';
            $this->lastRawOutput = $rawOutput;
            return $this->parseJsonQuestions($rawOutput);
        } catch (Exception $e) {
            Log::error('Gemini TOEFL generation failed: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Call OpenAI compatible chat completion API (OpenAI, Groq, OpenRouter).
     */
    protected function callOpenAiCompatible(string $providerName, string $baseUrl, string $model, ?string $apiKey, string $prompt, array $options = []): array
    {
        if (empty($apiKey)) {
            $envKey = strtoupper($providerName) . '_API_KEY';
            throw new Exception("{$envKey} tidak ditemukan di environment atau .env.");
        }

        $attempt = (int) ($options['attempt'] ?? 1);
        $temperature = min(0.75, 0.3 + ($attempt - 1) * 0.15);
        $url = rtrim($baseUrl, '/') . '/chat/completions';

        try {
            $response = Http::timeout(120)
                ->withHeaders([
                    'Authorization' => "Bearer {$apiKey}",
                    'Content-Type' => 'application/json',
                ])
                ->post($url, [
                    'model' => $model,
                    'messages' => [
                        [
                            'role' => 'system',
                            'content' => 'You are an ETS TOEFL ITP exam developer. Output valid JSON strictly.',
                        ],
                        [
                            'role' => 'user',
                            'content' => $prompt,
                        ],
                    ],
                    'response_format' => ['type' => 'json_object'],
                    'temperature' => $temperature,
                ]);

            if (!$response->successful()) {
                throw new Exception("{$providerName} API error (" . $response->status() . '): ' . $response->body());
            }

            $data = $response->json();
            $rawOutput = $data['choices'][0]['message']['content'] ?? '';
            $this->lastRawOutput = $rawOutput;
            return $this->parseJsonQuestions($rawOutput);
        } catch (Exception $e) {
            Log::error("{$providerName} TOEFL generation failed: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Extract and parse JSON questions array safely from raw text.
     */
    public function parseJsonQuestions(string $rawOutput): array
    {
        $rawOutput = trim($rawOutput);

        // Strip markdown blocks if any
        if (preg_match('/^```(?:json)?\s*([\s\S]*?)\s*```$/m', $rawOutput, $matches)) {
            $rawOutput = $matches[1];
        }

        $parsed = json_decode($rawOutput, true);

        if (!$parsed || !isset($parsed['questions']) || !is_array($parsed['questions'])) {
            // Regex fallback
            if (preg_match('/\{[\s\S]*"questions"\s*:\s*\[[\s\S]*\][\s\S]*\}/', $rawOutput, $matches)) {
                $parsed = json_decode($matches[0], true);
            }
        }

        if (!$parsed) {
            // Check if returned as a direct array of objects
            $directArray = json_decode($rawOutput, true);
            if (is_array($directArray) && isset($directArray[0]['sentence'])) {
                return $directArray;
            }

            // Truncation salvage: extract complete individual question objects from incomplete JSON
            preg_match_all('/\{\s*"type"\s*:\s*"[^"]+"[\s\S]*?"explanation"\s*:\s*"[^"]*?"\s*\}/m', $rawOutput, $matches);
            $salvaged = [];
            if (!empty($matches[0])) {
                foreach ($matches[0] as $qJson) {
                    $item = json_decode($qJson, true);
                    if ($item && !empty($item['sentence']) && (!empty($item['correct_answer']) || !empty($item['correct']))) {
                        $salvaged[] = $item;
                    }
                }
            }

            if (!empty($salvaged)) {
                return $salvaged;
            }

            throw new Exception('Gagal mem-parsing JSON soal dari respon model LLM: ' . substr($rawOutput, 0, 180));
        }

        return $parsed['questions'] ?? [];
    }

    /**
     * Generate mock questions offline using the existing question pool and theory definitions.
     */
    public function generateMockQuestions(int $count, ?ToeflSkill $targetSkill, array $options = []): array
    {
        $practiceFile = base_path('data/toefl_practice_structure.json');
        $pool = [];

        if (File::exists($practiceFile)) {
            $data = json_decode(File::get($practiceFile), true);
            $pool = $data['questions'] ?? [];
        }

        if (empty($pool)) {
            $pool = ToeflQuestion::inRandomOrder()->limit(30)->get()->map(function ($q) {
                return [
                    'type' => $q->type,
                    'cluster_id' => $q->cluster_id,
                    'module_code' => $q->module_code,
                    'sentence' => $q->sentence,
                    'options' => $q->options,
                    'correct' => $q->correct_answer,
                    'trap_type' => $q->trap_type,
                    'explanation' => $q->explanation,
                ];
            })->toArray();
        }

        $partType = $options['part_type'] ?? 'all';
        $clusterId = $options['cluster_id'] ?? null;

        $filteredPool = array_filter($pool, function ($q) use ($targetSkill, $clusterId, $partType) {
            if ($partType !== 'all' && ($q['type'] ?? '') !== $partType) {
                return false;
            }
            if ($targetSkill && ($q['module_code'] ?? '') !== $targetSkill->module_code) {
                return false;
            }
            if ($clusterId && ($q['cluster_id'] ?? 0) != $clusterId) {
                return false;
            }
            return true;
        });

        if (empty($filteredPool)) {
            $filteredPool = array_filter($pool, function ($q) use ($partType) {
                if ($partType !== 'all' && ($q['type'] ?? '') !== $partType) {
                    return false;
                }
                return true;
            });
            if (empty($filteredPool)) {
                $filteredPool = $pool;
            }
        }

        $results = [];
        $keys = array_values($filteredPool);
        $poolCount = count($keys);

        for ($i = 0; $i < $count; $i++) {
            $template = $keys[$i % $poolCount];
            // Clone with variation
            $results[] = [
                'type' => $template['type'] ?? 'part_a',
                'cluster_id' => $targetSkill?->cluster_id ?? ($template['cluster_id'] ?? 1),
                'module_code' => $targetSkill?->module_code ?? ($template['module_code'] ?? 'MOD-1.1'),
                'sentence' => $template['sentence'],
                'options' => $template['options'] ?? $template['underlines'] ?? [],
                'correct_answer' => $template['correct'] ?? $template['correct_answer'] ?? 'A',
                'trap_type' => $template['trap_type'] ?? 'TOEFL Structure Trap',
                'explanation' => $template['explanation'] ?? 'Penjelasan tata bahasa TOEFL terstandar.',
            ];
        }

        return $results;
    }

    /**
     * Normalize, validate, and optionally persist questions into database.
     */
    protected function processAndStoreQuestions(
        array $rawQuestions,
        string $provider,
        string $model,
        ?ToeflSkill $targetSkill,
        ?User $user,
        bool $saveToDb,
        ?int $targetClusterId = null,
        ?string $targetModuleCode = null,
        ?string $targetPartType = null,
        int $targetCount = 1
    ): array {
        $skillsByModule = ToeflSkill::pluck('id', 'module_code')->toArray();
        $processed = [];
        $discardedReasons = [];
        $itemIdx = 0;

        foreach ($rawQuestions as $q) {
            $itemIdx++;
            if (empty($q['sentence']) || empty($q['options']) || (empty($q['correct']) && empty($q['correct_answer']))) {
                $discardedReasons[] = "Item #{$itemIdx}: Missing sentence, options array, or correct answer.";
                continue;
            }

            $options = $q['options'];
            // Normalize options if keyed as A, B, C, D
            if (is_array($options) && isset($options['A']) && is_string($options['A'])) {
                $options = [
                    ['id' => 'A', 'text' => $options['A']],
                    ['id' => 'B', 'text' => $options['B']],
                    ['id' => 'C', 'text' => $options['C']],
                    ['id' => 'D', 'text' => $options['D']],
                ];
            }

            // 1. Resolve module_code: Target context overrides raw LLM hallucinated module_code
            $moduleCode = $targetModuleCode
                ?? $targetSkill?->module_code
                ?? ($q['module_code'] ?? null);

            // 2. Resolve skill_id from database
            $resolvedSkillId = $targetSkill?->id
                ?? ($moduleCode ? ($skillsByModule[$moduleCode] ?? null) : null);

            // 3. Resolve cluster_id: Derived from module_code, targetSkill, or targetClusterId
            $inferredClusterId = null;
            if ($moduleCode && preg_match('/^MOD-(\d+)/i', $moduleCode, $matches)) {
                $inferredClusterId = (int) $matches[1];
            }

            $clusterId = $targetClusterId
                ?? $targetSkill?->cluster_id
                ?? $inferredClusterId
                ?? ($q['cluster_id'] ?? 1);

            // 4. Resolve part type (part_a / part_b): Enforce static targetPartType if specified
            $type = ($targetPartType && $targetPartType !== 'all')
                ? $targetPartType
                : ($q['type'] ?? 'part_a');

            $sentence = trim($q['sentence']);

            // Deduplication against current execution run (for real AI models)
            if ($provider !== 'mock') {
                $normSentence = strtolower(preg_replace('/\s+/', ' ', preg_replace('/[^\w\s]/', '', $sentence)));
                if (isset(self::$seenSentences[$normSentence])) {
                    $discardedReasons[] = "Item #{$itemIdx}: Sentence is a duplicate of a previously generated question in this run.";
                    continue;
                }
                self::$seenSentences[$normSentence] = true;
            }

            // Part A Validation & Auto-Repair: Must have at least 1 blank `_______`
            if ($type === 'part_a') {
                if (!str_contains($sentence, '_______')) {
                    if (preg_match('/_{3,}/', $sentence)) {
                        $sentence = preg_replace('/_{3,}/', '_______', $sentence);
                    } elseif (preg_match('/\[\s*\.{3,}\s*\]|\[\s*_\s*\]|\(\s*\.\.\.\s*\)|\.{3,}/', $sentence)) {
                        $sentence = preg_replace('/\[\s*\.{3,}\s*\]|\[\s*_\s*\]|\(\s*\.\.\.\s*\)|\.{3,}/', '_______', $sentence);
                    } elseif (str_contains($sentence, '  ')) {
                        $sentence = preg_replace('/\s{2,}/', ' _______ ', $sentence, 1);
                    } else {
                        $discardedReasons[] = "Item #{$itemIdx}: Part A sentence lacks required '_______' blank.";
                        continue;
                    }
                }
            }

            // Part B Validation & Multi-Stage Auto-Repair: Must have 4 marked segments {word} (A) ... {word} (D)
            if ($type === 'part_b') {
                preg_match_all('/\{[^}]+\}\s*\([A-D]\)/', $sentence, $segmentMatches);
                if (count($segmentMatches[0]) !== 4) {
                    $repairedSentence = $sentence;

                    // Stage 1: Normalize markdown / square brackets: [word] (A) -> {word} (A)
                    $repairedSentence = preg_replace('/\[([^\]]+)\]\s*\(([A-D])\)/', '{$1} ($2)', $repairedSentence);
                    $repairedSentence = preg_replace('/\*\*([^*]+)\*\*\s*\(([A-D])\)/', '{$1} ($2)', $repairedSentence);
                    $repairedSentence = preg_replace('/_([^_]+)_\s*\(([A-D])\)/', '{$1} ($2)', $repairedSentence);

                    // Stage 2: Prefix format (A) {word} or (A) word -> {word} (A)
                    $repairedSentence = preg_replace('/\(([A-D])\)\s*\{([^}]+)\}/', '{$2} ($1)', $repairedSentence);

                    // Stage 3: Auto-repair unbraced segments like: word (A) ... word (D)
                    $repairedSentence = preg_replace_callback(
                        '/(?<!\{)\b([A-Za-z0-9_\-\'\s]+?)\b(?!\})\s*\(([A-D])\)/',
                        function ($m) {
                            return '{' . trim($m[1]) . '} (' . $m[2] . ')';
                        },
                        $repairedSentence
                    );

                    preg_match_all('/\{[^}]+\}\s*\([A-D]\)/', $repairedSentence, $repairedMatches);
                    if (count($repairedMatches[0]) === 4) {
                        $sentence = $repairedSentence;
                    } else {
                        // Stage 4 (Smart Option-Based Injection): If model provided 4 options A, B, C, D,
                        // locate their texts within the sentence and inject the curly-braced markers!
                        $optMap = [];
                        if (is_array($options) && count($options) >= 4) {
                            foreach ($options as $opt) {
                                if (isset($opt['id'], $opt['text']) && in_array(strtoupper($opt['id']), ['A', 'B', 'C', 'D'])) {
                                    $optMap[strtoupper($opt['id'])] = trim($opt['text']);
                                }
                            }
                        }

                        if (count($optMap) === 4 && !empty($optMap['A']) && !empty($optMap['B']) && !empty($optMap['C']) && !empty($optMap['D'])) {
                            // Strip any existing stray marker annotations first
                            $cleanSentence = preg_replace('/\s*\([A-D]\)/', '', $sentence);
                            $cleanSentence = str_replace(['{', '}'], '', $cleanSentence);

                            $posA = stripos($cleanSentence, $optMap['A']);
                            $posB = ($posA !== false) ? stripos($cleanSentence, $optMap['B'], $posA + strlen($optMap['A'])) : false;
                            $posC = ($posB !== false) ? stripos($cleanSentence, $optMap['C'], $posB + strlen($optMap['B'])) : false;
                            $posD = ($posC !== false) ? stripos($cleanSentence, $optMap['D'], $posC + strlen($optMap['C'])) : false;

                            if ($posA !== false && $posB !== false && $posC !== false && $posD !== false) {
                                // Reconstruct sentence by replacing in reverse order (D -> C -> B -> A) to preserve offsets
                                $injections = [
                                    ['pos' => $posD, 'len' => strlen($optMap['D']), 'text' => $optMap['D'], 'id' => 'D'],
                                    ['pos' => $posC, 'len' => strlen($optMap['C']), 'text' => $optMap['C'], 'id' => 'C'],
                                    ['pos' => $posB, 'len' => strlen($optMap['B']), 'text' => $optMap['B'], 'id' => 'B'],
                                    ['pos' => $posA, 'len' => strlen($optMap['A']), 'text' => $optMap['A'], 'id' => 'A'],
                                ];
                                $injected = $cleanSentence;
                                foreach ($injections as $inj) {
                                    $injected = substr_replace($injected, "{" . $inj['text'] . "} (" . $inj['id'] . ")", $inj['pos'], $inj['len']);
                                }

                                preg_match_all('/\{[^}]+\}\s*\([A-D]\)/', $injected, $injMatches);
                                if (count($injMatches[0]) === 4) {
                                    $sentence = $injected;
                                }
                            }
                        }

                        // Final check after all stages
                        preg_match_all('/\{[^}]+\}\s*\([A-D]\)/', $sentence, $finalMatches);
                        if (count($finalMatches[0]) !== 4) {
                            $discardedReasons[] = "Item #{$itemIdx}: Part B sentence does not contain 4 marked '{word} (A)..(D)' segments.";
                            continue;
                        }
                    }
                }

                // Check explanation for all-TEPAT flaw (no error in Part B)
                $exp = $q['explanation'] ?? '';
                if (str_contains($exp, '- (A) TEPAT') && str_contains($exp, '- (B) TEPAT') && str_contains($exp, '- (C) TEPAT') && str_contains($exp, '- (D) TEPAT')) {
                    $discardedReasons[] = "Item #{$itemIdx}: Part B explanation marks all 4 segments as TEPAT (no grammatical flaw).";
                    continue;
                }
            }

            $correctAnswer = strtoupper(trim($q['correct_answer'] ?? $q['correct'] ?? 'A'));

            $questionData = [
                'skill_id' => $resolvedSkillId,
                'section' => 'structure',
                'type' => $type,
                'cluster_id' => $clusterId,
                'module_code' => $moduleCode,
                'sentence' => $sentence,
                'options' => $options,
                'correct_answer' => $correctAnswer,
                'trap_type' => $q['trap_type'] ?? 'TOEFL Structure Trap',
                'explanation' => $q['explanation'] ?? 'Penjelasan tata bahasa TOEFL.',
                'is_ai_generated' => true,
                'ai_provider' => $provider,
                'ai_model' => $model,
            ];

            if ($saveToDb) {
                if ($user) {
                    $questionData['created_by_user_id'] = $user->id;
                }
                $modelRecord = ToeflQuestion::create($questionData);
                $questionData['id'] = $modelRecord->id;
            } else {
                $questionData['id'] = null;
            }

            $processed[] = $questionData;
        }

        if (empty($processed)) {
            $reasonDetail = !empty($discardedReasons) ? "\nAlasan Penolakan: " . implode(' | ', $discardedReasons) : '';
            $this->lastDiscardedReasons = $discardedReasons;
            throw new Exception('Tidak ada butir soal valid yang dapat diproses dari output model.' . $reasonDetail);
        }

        $this->lastDiscardedReasons = $discardedReasons;

        return $processed;
    }
}
