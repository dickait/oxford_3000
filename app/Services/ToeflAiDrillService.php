<?php

namespace App\Services;

use App\Models\ToeflQuestion;
use App\Models\ToeflSkill;
use App\Models\User;
use Exception;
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
            $response = Http::timeout(3)->get(rtrim($host, '/') . '/api/tags');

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
                'message' => 'Tidak dapat terhubung ke Ollama (' . $e->getMessage() . '). Pastikan server Ollama sudah berjalan.',
            ];
        }
    }

    /**
     * Generate authentic TOEFL Structure practice questions using Ollama LLM with high-yield pedagogical prompting.
     */
    public function generateQuestions(array $params, User $user): array
    {
        $provider = $params['provider'] ?? 'ollama';
        $host = rtrim($params['host'] ?? 'http://localhost:11434', '/');
        $model = $params['model'] ?? 'qwen2.5:7b';
        $count = min(max((int) ($params['count'] ?? 5), 1), 15);
        $skillId = !empty($params['skill_id']) ? (int) $params['skill_id'] : null;

        $targetSkill = null;
        if ($skillId) {
            $targetSkill = ToeflSkill::find($skillId);
        }

        $systemPrompt = $this->buildPedagogicalPrompt($count, $targetSkill);

        if ($provider === 'ollama') {
            return $this->callOllama($host, $model, $systemPrompt, $targetSkill, $user);
        }

        throw new Exception("Provider {$provider} belum didukung secara langsung.");
    }

    /**
     * Build authentic ETS TOEFL ITP prompt with few-shot exemplars and strict linguistic rules.
     */
    protected function buildPedagogicalPrompt(int $count, ?ToeflSkill $targetSkill): string
    {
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
  "correct": "B",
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
  "correct": "D",
  "trap_type": "Paired Conjunction Trap",
  "explanation": "Kata hubung berpasangan untuk 'both' adalah 'and' (Both X and Y), BUKAN 'as well as'.\\n\\nAnalisis:\\n- (A) tepat sebagai noun phrase subject.\\n- (B) tepat sebagai correlative conjunction pembuka.\\n- (C) tepat sebagai plural noun object.\\n- (D) SALAH ──► harus diganti menjadi 'and' agar berpasangan serasi dengan 'both'."
}
JSON;

        if ($targetSkill) {
            $triggerStr = !empty($targetSkill->triggers) ? json_encode($targetSkill->triggers) : 'Standard ETS triggers';

            $focusInstructions = <<<TXT
FOCUS SKILL DIRECTIVE:
You must generate all {$count} questions STRICTLY testing:
- Module: {$targetSkill->module_code} — {$targetSkill->title}
- Concept Subtitle: {$targetSkill->subtitle}
- Core Formula: {$targetSkill->formula}
- Key Trap to Test: {$targetSkill->trap}
- Triggers to Incorporate: {$triggerStr}
- Mix both Part A (Sentence Completion) and Part B (Written Expression) variations for this specific skill where appropriate.
TXT;
        } else {
            $partACount = (int) ceil($count * 0.6);
            $partBCount = $count - $partACount;

            $focusInstructions = <<<TXT
MIXED EXAM DIRECTIVE:
You must generate {$count} questions with a diverse, balanced mix across the 6 ETS TOEFL ITP Clusters:
- {$partACount} Questions of Part A (Sentence Completion with _______)
- {$partBCount} Questions of Part B (Written Expression / Error Identification with 4 labeled parts)

MANDATORY CLUSTER COVERAGE (DO NOT repeat the same grammar topic!):
1. Klaster 1: Verb Mastery (Subjunctive Mood 'demand/suggest that S + V1', Passive with Inanimate Subject, Modal Auxiliaries).
2. Klaster 2: Sentence Essentials (Missing Subject after Prepositional Phrase, Appositive commas, Subject-Verb Agreement with 'Each of/The number of/A number of').
3. Klaster 3: Advanced Clauses (Connector vs Preposition 'Although vs Despite' / 'Because vs Because of', Noun Clause as Subject 'What/That', Adjective Clause with redundant pronoun).
4. Klaster 4: Inversions (Negative Adverb Inversion 'Rarely/Seldom/Not only + Aux + S + V', Conditional Inversion 'Had they known / Should you need').
5. Klaster 5: Reduced Clauses (Reduced Adjective Clause 'The artifacts [discovered/discovering] by archaeologists', Dangling Modifier).
6. Klaster 6: Parallelism & Word Forms (Parallel series, Correlative 'Both...and / Not only...but also', Adjective vs Adverb 'developed rapid -> rapidly').
TXT;
        }

        return <<<EOT
You are an elite ETS TOEFL ITP test developer and English Linguistics Professor.
Your task is to generate {$count} authentic, challenging, high-yield Section 2: Structure & Written Expression multiple choice questions.

ACADEMIC DOMAIN CONSTRAINTS:
1. Sentence Contexts: Strictly use academic disciplines (Astrophysics, Marine Biology, Archaeology, Paleontology, Organic Chemistry, Linguistics, Economic History, Earth Science). NEVER use casual/childish everyday conversation (e.g. "John bought a car", "She goes to school").
2. Sentence Length & Complexity: 18 - 32 words per sentence with compound-complex syntax.
3. Part A Format: Exactly ONE blank `_______`. Distractors must include classic ETS traps (Double Subject, Double Verb without connector, Wrong Participle Voice, Preposition used where Conjunction needed).
4. Part B Format: The sentence MUST contain 4 marked segments formatted as `{word or phrase} (A)`, `{word or phrase} (B)`, `{word or phrase} (C)`, `{word or phrase} (D)`. The options array must match those 4 exact segments. Exactly ONE segment must contain an unambiguous grammatical flaw according to standard TOEFL rules.
5. Explanation Language: Comprehensive, professional Indonesian explaining: (1) The specific grammar rule, and (2) An "Eliminasi / Analisis" breakdown for each distractor.

{$focusInstructions}

FEW-SHOT GOLD STANDARD EXEMPLARS:
Example 1 (Part A):
{$exemplarA}

Example 2 (Part B):
{$exemplarB}

OUTPUT FORMAT:
Return ONLY a valid JSON object matching this exact schema without markdown wrap or conversational intro:
{
  "questions": [
    {
      "type": "part_a" or "part_b",
      "cluster_id": 1, 2, 3, 4, 5, or 6,
      "module_code": "MOD-X.Y",
      "sentence": "The complete sentence string...",
      "options": [
        {"id": "A", "text": "Option text A"},
        {"id": "B", "text": "Option text B"},
        {"id": "C", "text": "Option text C"},
        {"id": "D", "text": "Option text D"}
      ],
      "correct": "A" or "B" or "C" or "D",
      "trap_type": "Name of the grammar trap",
      "explanation": "Penjelasan rinci tata bahasa dalam bahasa Indonesia beserta eliminasi opsi lainnya."
    }
  ]
}
EOT;
    }

    /**
     * Call Ollama local generate API and parse structured JSON.
     */
    protected function callOllama(string $host, string $model, string $prompt, ?ToeflSkill $targetSkill, User $user): array
    {
        try {
            // Extended timeout up to 300 seconds for local CPU/GPU inference & model loading
            $response = Http::timeout(300)->post("{$host}/api/generate", [
                'model' => $model,
                'prompt' => $prompt,
                'format' => 'json',
                'stream' => false,
                'options' => [
                    'temperature' => 0.35,
                    'top_p' => 0.9,
                    'num_predict' => 3800,
                ],
            ]);

            if (!$response->successful()) {
                throw new Exception('Ollama server error: ' . $response->body());
            }

            $rawOutput = $response->json('response') ?? '';
            $parsed = json_decode($rawOutput, true);

            if (!$parsed || !isset($parsed['questions']) || !is_array($parsed['questions'])) {
                // Try fallback regex extraction if wrapped in JSON markdown
                if (preg_match('/\{[\s\S]*\}/', $rawOutput, $matches)) {
                    $parsed = json_decode($matches[0], true);
                }
            }

            if (!$parsed || !isset($parsed['questions']) || empty($parsed['questions'])) {
                throw new Exception('Model tidak menghasilkan output JSON yang valid. Output: ' . substr($rawOutput, 0, 200));
            }

            // Map skills for quick lookup
            $skillsByModule = ToeflSkill::pluck('id', 'module_code')->toArray();

            $savedQuestions = [];
            foreach ($parsed['questions'] as $q) {
                if (empty($q['sentence']) || empty($q['options']) || empty($q['correct'])) {
                    continue;
                }

                $options = $q['options'];
                // Format options to standard format if associative
                if (is_array($options) && isset($options['A']) && is_string($options['A'])) {
                    $options = [
                        ['id' => 'A', 'text' => $options['A']],
                        ['id' => 'B', 'text' => $options['B']],
                        ['id' => 'C', 'text' => $options['C']],
                        ['id' => 'D', 'text' => $options['D']],
                    ];
                }

                $moduleCode = $q['module_code'] ?? ($targetSkill?->module_code);
                $resolvedSkillId = $targetSkill?->id ?? ($moduleCode ? ($skillsByModule[$moduleCode] ?? null) : null);
                $clusterId = $q['cluster_id'] ?? ($targetSkill?->cluster_id ?? 1);

                $questionModel = ToeflQuestion::create([
                    'skill_id' => $resolvedSkillId,
                    'section' => 'structure',
                    'type' => $q['type'] ?? 'part_a',
                    'cluster_id' => $clusterId,
                    'module_code' => $moduleCode,
                    'sentence' => $q['sentence'],
                    'options' => $options,
                    'correct_answer' => strtoupper(trim($q['correct'])),
                    'trap_type' => $q['trap_type'] ?? 'TOEFL Structure Trap',
                    'explanation' => $q['explanation'] ?? 'Penjelasan tata bahasa TOEFL.',
                    'is_ai_generated' => true,
                    'ai_provider' => 'ollama',
                    'ai_model' => $model,
                    'created_by_user_id' => $user->id,
                ]);

                $savedQuestions[] = [
                    'id' => $questionModel->id,
                    'type' => $questionModel->type,
                    'cluster_id' => $questionModel->cluster_id,
                    'module_code' => $questionModel->module_code,
                    'sentence' => $questionModel->sentence,
                    'options' => $questionModel->options,
                    'trap_type' => $questionModel->trap_type,
                    'skill_title' => $targetSkill?->title ?? ($questionModel->skill?->title ?? 'TOEFL Structure Practice'),
                ];
            }

            if (empty($savedQuestions)) {
                throw new Exception('Gagal menyimpan butir soal hasil AI ke database.');
            }

            return $savedQuestions;
        } catch (Exception $e) {
            Log::error('TOEFL AI Drill Generator failed: ' . $e->getMessage());
            throw $e;
        }
    }
}
