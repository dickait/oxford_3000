<?php

namespace App\Console\Commands;

use App\Models\ToeflQuestion;
use App\Models\ToeflSkill;
use App\Services\ToeflAiDrillService;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class GenerateToeflQuestionsCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'toefl:generate
        {--count= : Total jumlah butir soal yang ingin digenerate}
        {--batch-size=5 : Jumlah butir soal per batch request LLM (default: 5)}
        {--provider= : Provider AI (ollama, gemini, openai, groq, openrouter, mock)}
        {--model= : Nama model AI (misal: gemini-1.5-flash, qwen2.5:7b, gpt-4o-mini)}
        {--host= : URL host Ollama jika memakai Ollama (default: http://localhost:11434)}
        {--cluster= : Filter Klaster 1-6 atau "all"}
        {--module= : Filter kode modul (misal: MOD-1.1, MOD-4.1) atau "all"}
        {--part= : Tipe soal: all, part_a, part_b (default: all)}
        {--difficulty= : Tingkat kesulitan: standard, advanced (default: standard)}
        {--save= : Target penyimpanan: db, json, both (default: db)}
        {--output= : Path file output JSON jika menyimpan ke json/both}
        {--delay=1 : Jeda waktu detik antar batch (default: 1)}
        {--retries=3 : Jumlah percobaan ulang jika satu batch gagal (default: 3)}
        {--interactive : Jalankan wizard CLI interaktif langkah demi langkah}';

    /**
     * The console command description.
     */
    protected $description = 'Generate butir soal latihan TOEFL Structure & Written Expression terstandar ETS berbasis AI';

    protected ToeflAiDrillService $aiService;

    public function __construct(ToeflAiDrillService $aiService)
    {
        parent::__construct();
        $this->aiService = $aiService;
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->printBanner();

        $isInteractive = $this->option('interactive') || empty($this->option('count'));

        if ($isInteractive) {
            $config = $this->runInteractiveWizard();
        } else {
            $config = $this->resolveCliOptions();
        }

        if (!$config) {
            $this->warn('Operasi dibatalkan.');
            return Command::SUCCESS;
        }

        return $this->executeGeneration($config);
    }

    /**
     * Display a header banner in terminal.
     */
    protected function printBanner(): void
    {
        $this->line('');
        $this->line('<fg=cyan;options=bold>========================================================================</>');
        $this->line('<fg=white;options=bold>  ETS TOEFL ITP STRUCTURE & WRITTEN EXPRESSION AI GENERATOR ENGINE     </>');
        $this->line('<fg=gray>  Referensi: data/toefl_theory_structure.json & data/toefl_practice_structure.json</>');
        $this->line('<fg=cyan;options=bold>========================================================================</>');
        $this->line('');
    }

    /**
     * Interactive step-by-step CLI questionnaire.
     */
    protected function runInteractiveWizard(): ?array
    {
        $ollamaHost = $this->option('host') ?: env('OLLAMA_HOST', 'http://localhost:11434');
        $this->info('Mendeteksi ketersediaan AI Provider di sistem...');
        $availableProviders = $this->aiService->detectAvailableProviders($ollamaHost);

        $providerChoices = [];
        foreach ($availableProviders as $key => $p) {
            $statusBadge = $p['available'] ? '<fg=green>AKTIF</>' : '<fg=yellow>TIDAK AKTIF</>';
            $providerChoices[$key] = sprintf('%-12s | %s [%s] (%s)', strtoupper($key), $p['name'], $statusBadge, $p['description']);
        }

        // 1. Pilih Provider
        $selectedProviderKey = $this->choice(
            'Pilih AI Provider yang ingin Anda gunakan:',
            $providerChoices,
            $this->determineDefaultProviderKey($availableProviders)
        );

        $providerInfo = $availableProviders[$selectedProviderKey];

        // 2. Pilih Model
        $defaultModel = $providerInfo['default_model'];
        if ($selectedProviderKey === 'ollama' && !empty($providerInfo['models'])) {
            $modelNames = array_column($providerInfo['models'], 'name');
            $modelNames[] = 'Input model manual lainnya...';
            $selectedModel = $this->choice('Pilih model Ollama yang terpasang di sistem:', $modelNames, 0);
            if ($selectedModel === 'Input model manual lainnya...') {
                $selectedModel = $this->ask('Masukkan nama model Ollama:', $defaultModel);
            }
        } else {
            $selectedModel = $this->ask("Nama model {$providerInfo['name']}:", $defaultModel);
        }

        // 3. Jumlah Soal & Batch
        $totalCount = (int) $this->ask('Berapa banyak total butir soal yang ingin digenerate?', '10');
        if ($totalCount <= 0) {
            $totalCount = 10;
        }

        $batchSize = (int) $this->ask('Jumlah soal per batch request LLM (rekomendasi: 5)?', '5');
        if ($batchSize <= 0) {
            $batchSize = 5;
        }

        // 4. Format Soal (Part A / Part B / All)
        $partChoices = [
            'all' => 'Campuran Standar ETS (~60% Part A Completion, ~40% Part B Written Expression)',
            'part_a' => 'Khusus Part A: Sentence Completion (Pilihan Ganda dengan Blank _______)',
            'part_b' => 'Khusus Part B: Written Expression (Error Identification dengan 4 Bagian Digarisbawahi)',
        ];
        $partType = $this->choice('Pilih format tipe soal:', $partChoices, 'all');

        // 5. Cakupan Silabus (Klaster / Modul)
        $clusterChoices = [
            'all' => 'Semua Klaster (Campuran Merata 6 Klaster ETS TOEFL ITP)',
            'each' => 'SETIAP Modul (Generate jumlah --count untuk SETIAP 22 Modul dari MOD-1.1 s.d. MOD-6.3)',
            '1' => 'Klaster 1: Verb Mastery (Tenses, Passive Voice, Subjunctive, Modals)',
            '2' => 'Klaster 2: Sentence Essentials (Subject-Verb Agreement, Appositives, Prepositions)',
            '3' => 'Klaster 3: Advanced Clauses (Connectors, Noun Clauses, Adjective Clauses)',
            '4' => 'Klaster 4: Inversions (Negative Adverbs, Conditionals, Place Inversion)',
            '5' => 'Klaster 5: Reduced Clauses (Participles, Reduced Relatives, Dangling Modifiers)',
            '6' => 'Klaster 6: Parallelism & Word Forms (Parallel series, Correlatives, Word Form Traps)',
            'specific_module' => 'Pilih Modul Spesifik Tertentu (MOD-1.1 s.d. MOD-6.3)',
        ];
        $clusterSelection = $this->choice('Pilih cakupan materi/klaster:', $clusterChoices, 'all');

        $selectedModule = null;
        $selectedCluster = null;

        if ($clusterSelection === 'specific_module') {
            $skills = ToeflSkill::orderBy('cluster_id')->orderBy('sort_order')->get();
            $moduleChoices = [];
            foreach ($skills as $skill) {
                $moduleChoices[$skill->module_code] = sprintf('[%s] %s — %s', $skill->module_code, $skill->title, $skill->subtitle);
            }
            if (!empty($moduleChoices)) {
                $selectedModule = $this->choice('Pilih modul spesifik yang ingin dibor secara intensif:', $moduleChoices);
            }
        } elseif ($clusterSelection === 'each') {
            $selectedModule = 'each';
        } elseif ($clusterSelection !== 'all') {
            $selectedCluster = (int) $clusterSelection;
        }

        // 6. Tingkat Kesulitan
        $difficultyChoices = [
            'standard' => 'Standar ETS ITP (Target Skor 450 - 550) - Penanda tenses & klausul jelas',
            'advanced' => 'Advanced Trap Master (Target Skor 550 - 677) - Jebakan inversi rumit & appositive panjang',
        ];
        $difficulty = $this->choice('Pilih tingkat kesulitan soal:', $difficultyChoices, 'standard');

        // 7. Target Penyimpanan
        $saveChoices = [
            'db' => 'Database Langsung (Tabel toefl_questions, siap dimainkan di aplikasi)',
            'both' => 'Keduanya (Simpan ke Database + Export Arsip File JSON)',
            'json' => 'Hanya File JSON (Disimpan ke folder data/generated/)',
        ];
        $saveDest = $this->choice('Pilih tujuan penyimpanan hasil generate:', $saveChoices, 'db');

        $outputFile = null;
        if (in_array($saveDest, ['json', 'both'])) {
            $defaultJsonPath = 'data/generated/toefl_generated_' . date('Ymd_His') . '.json';
            $outputFile = $this->ask('Lokasi/nama file output JSON:', $defaultJsonPath);
        }

        // Tampilkan Ringkasan Konfigurasi
        $this->line('');
        $this->info('=== RINGKASAN KONFIGURASI GENERATOR ===');
        $this->table(
            ['Parameter', 'Nilai'],
            [
                ['AI Provider', strtoupper($selectedProviderKey)],
                ['AI Model', $selectedModel],
                ['Total Target Soal', $selectedModule === 'each' ? "{$totalCount} butir x 22 Modul = " . ($totalCount * 22) . ' butir' : $totalCount . ' butir'],
                ['Batch Size', $batchSize . ' butir / request'],
                ['Format Tipe Soal', strtoupper($partType)],
                ['Materi / Silabus', $selectedModule === 'each' ? 'SETIAP MODUL (22 Modul dari MOD-1.1 s.d. MOD-6.3)' : ($selectedModule ? "Modul Spesifik: {$selectedModule}" : ($selectedCluster ? "Klaster {$selectedCluster}" : 'Campuran Merata (All Clusters)'))],
                ['Tingkat Kesulitan', strtoupper($difficulty)],
                ['Tujuan Simpan', strtoupper($saveDest) . ($outputFile ? " -> {$outputFile}" : '')],
            ]
        );

        if (!$this->confirm('Apakah Anda ingin memulai proses generate sekarang?', true)) {
            return null;
        }

        return [
            'provider' => $selectedProviderKey,
            'model' => $selectedModel,
            'host' => $ollamaHost,
            'count' => $totalCount,
            'batch_size' => $batchSize,
            'part_type' => $partType,
            'cluster_id' => $selectedCluster,
            'module_code' => $selectedModule,
            'difficulty' => $difficulty,
            'save' => $saveDest,
            'output' => $outputFile,
            'delay' => (int) ($this->option('delay') ?: 1),
            'retries' => (int) ($this->option('retries') ?: 3),
        ];
    }

    /**
     * Resolve CLI options passed directly without wizard.
     */
    protected function resolveCliOptions(): array
    {
        $ollamaHost = $this->option('host') ?: env('OLLAMA_HOST', 'http://localhost:11434');
        $provider = strtolower($this->option('provider') ?: 'gemini');
        $model = $this->option('model');
        $totalCount = max(1, (int) ($this->option('count') ?: 5));
        $batchSize = max(1, (int) ($this->option('batch-size') ?: 5));
        $partType = $this->option('part') ?: 'all';
        $cluster = $this->option('cluster');
        $module = $this->option('module');
        $difficulty = $this->option('difficulty') ?: 'standard';
        $save = $this->option('save') ?: 'db';
        $output = $this->option('output');

        if (in_array($save, ['json', 'both']) && empty($output)) {
            $output = 'data/generated/toefl_generated_' . date('Ymd_His') . '.json';
        }

        return [
            'provider' => $provider,
            'model' => $model,
            'host' => $ollamaHost,
            'count' => $totalCount,
            'batch_size' => $batchSize,
            'part_type' => $partType,
            'cluster_id' => (!empty($cluster) && $cluster !== 'all') ? (int) $cluster : null,
            'module_code' => (!empty($module) && $module !== 'all') ? $module : null,
            'difficulty' => $difficulty,
            'save' => $save,
            'output' => $output,
            'delay' => max(0, (int) ($this->option('delay') ?: 1)),
            'retries' => max(1, (int) ($this->option('retries') ?: 3)),
        ];
    }

    /**
     * Determine best default provider based on available keys and status.
     */
    protected function determineDefaultProviderKey(array $providers): string
    {
        if (!empty($providers['gemini']['available'])) {
            return 'gemini';
        }
        if (!empty($providers['ollama']['available'])) {
            return 'ollama';
        }
        if (!empty($providers['openai']['available'])) {
            return 'openai';
        }
        if (!empty($providers['groq']['available'])) {
            return 'groq';
        }
        return 'mock';
    }

    /**
     * Execute the generation batches with retries and persistence.
     */
    protected function executeGeneration(array $config): int
    {
        $totalCount = $config['count'];
        $batchSize = $config['batch_size'];
        $saveToDb = in_array($config['save'], ['db', 'both']);
        $saveToJson = in_array($config['save'], ['json', 'both']);
        $outputFile = $config['output'] ? base_path($config['output']) : null;

        $allModules = [
            'MOD-1.1', 'MOD-1.2', 'MOD-1.3', 'MOD-1.4', 'MOD-1.5',
            'MOD-2.1', 'MOD-2.2', 'MOD-2.3', 'MOD-2.4', 'MOD-2.5',
            'MOD-3.1', 'MOD-3.2', 'MOD-3.3', 'MOD-3.4',
            'MOD-4.1', 'MOD-4.2', 'MOD-4.3',
            'MOD-5.1', 'MOD-5.2',
            'MOD-6.1', 'MOD-6.2', 'MOD-6.3',
        ];

        $batchList = [];
        $isEachModuleMode = in_array(strtolower((string) $config['module_code']), ['each', 'all-modules', 'by-module', 'every']);

        // Dual Track Domain Counters: Part A begins at index 0, Part B begins at index 5 (offset by 5 to prevent domain clash)
        $partATrackIndex = 0;
        $partBTrackIndex = 5;
        $mixedTrackIndex = 0;
        $userPartType = $config['part_type'] ?? 'all';

        if ($isEachModuleMode) {
            foreach ($allModules as $modCode) {
                preg_match('/^MOD-(\d+)/i', $modCode, $m);
                $cId = isset($m[1]) ? (int) $m[1] : 1;

                if ($batchSize === 1) {
                    if ($userPartType === 'part_a') {
                        $targetPartA = $totalCount;
                        $targetPartB = 0;
                    } elseif ($userPartType === 'part_b') {
                        $targetPartA = 0;
                        $targetPartB = $totalCount;
                    } else {
                        $targetPartA = (int) floor($totalCount / 2);
                        $targetPartB = $totalCount - $targetPartA;
                    }

                    $pA = $targetPartA;
                    $pB = $targetPartB;
                    $partsQueue = [];
                    while ($pA > 0 || $pB > 0) {
                        if ($pA > 0) {
                            $partsQueue[] = 'part_a';
                            $pA--;
                        }
                        if ($pB > 0) {
                            $partsQueue[] = 'part_b';
                            $pB--;
                        }
                    }

                    foreach ($partsQueue as $pType) {
                        if ($pType === 'part_a') {
                            $dIdx = $partATrackIndex % 10;
                            $partATrackIndex++;
                        } else {
                            $dIdx = $partBTrackIndex % 10;
                            $partBTrackIndex++;
                        }

                        $batchList[] = [
                            'count' => 1,
                            'module_code' => $modCode,
                            'cluster_id' => $cId,
                            'part_type' => $pType,
                            'domain_index' => $dIdx,
                        ];
                    }
                } else {
                    $rem = $totalCount;
                    while ($rem > 0) {
                        $cur = min($rem, $batchSize);
                        if ($userPartType === 'part_a') {
                            $pType = 'part_a';
                            $dIdx = $partATrackIndex % 10;
                            $partATrackIndex++;
                        } elseif ($userPartType === 'part_b') {
                            $pType = 'part_b';
                            $dIdx = $partBTrackIndex % 10;
                            $partBTrackIndex++;
                        } else {
                            $pType = 'all';
                            $dIdx = $mixedTrackIndex % 10;
                            $mixedTrackIndex++;
                        }

                        $batchList[] = [
                            'count' => $cur,
                            'module_code' => $modCode,
                            'cluster_id' => $cId,
                            'part_type' => $pType,
                            'domain_index' => $dIdx,
                        ];
                        $rem -= $cur;
                    }
                }
            }
            $grandTotalCount = count($allModules) * $totalCount;
        } else {
            $grandTotalCount = $totalCount;
            if ($batchSize === 1) {
                if ($userPartType === 'part_a') {
                    $targetPartA = $totalCount;
                    $targetPartB = 0;
                } elseif ($userPartType === 'part_b') {
                    $targetPartA = 0;
                    $targetPartB = $totalCount;
                } else {
                    $targetPartA = (int) floor($totalCount / 2);
                    $targetPartB = $totalCount - $targetPartA;
                }

                $pA = $targetPartA;
                $pB = $targetPartB;
                $partsQueue = [];
                while ($pA > 0 || $pB > 0) {
                    if ($pA > 0) {
                        $partsQueue[] = 'part_a';
                        $pA--;
                    }
                    if ($pB > 0) {
                        $partsQueue[] = 'part_b';
                        $pB--;
                    }
                }

                foreach ($partsQueue as $pType) {
                    $targetCluster = $config['cluster_id'];
                    if (empty($targetCluster) && empty($config['module_code'])) {
                        $targetCluster = (count($batchList) % 6) + 1;
                    }

                    if ($pType === 'part_a') {
                        $dIdx = $partATrackIndex % 10;
                        $partATrackIndex++;
                    } else {
                        $dIdx = $partBTrackIndex % 10;
                        $partBTrackIndex++;
                    }

                    $batchList[] = [
                        'count' => 1,
                        'module_code' => $config['module_code'],
                        'cluster_id' => $targetCluster,
                        'part_type' => $pType,
                        'domain_index' => $dIdx,
                    ];
                }
            } else {
                $remaining = $totalCount;
                while ($remaining > 0) {
                    $currentBatch = min($remaining, $batchSize);
                    $targetCluster = $config['cluster_id'];
                    if (empty($targetCluster) && empty($config['module_code'])) {
                        $targetCluster = (count($batchList) % 6) + 1;
                    }

                    if ($userPartType === 'part_a') {
                        $pType = 'part_a';
                        $dIdx = $partATrackIndex % 10;
                        $partATrackIndex++;
                    } elseif ($userPartType === 'part_b') {
                        $pType = 'part_b';
                        $dIdx = $partBTrackIndex % 10;
                        $partBTrackIndex++;
                    } else {
                        $pType = 'all';
                        $dIdx = $mixedTrackIndex % 10;
                        $mixedTrackIndex++;
                    }

                    $batchList[] = [
                        'count' => $currentBatch,
                        'module_code' => $config['module_code'],
                        'cluster_id' => $targetCluster,
                        'part_type' => $pType,
                        'domain_index' => $dIdx,
                    ];
                    $remaining -= $currentBatch;
                }
            }
        }

        $totalBatches = count($batchList);
        $summaryText = $isEachModuleMode ? "{$grandTotalCount} butir soal ({$totalCount} soal x 22 modul)" : "{$grandTotalCount} butir soal";
        $this->info("\nMemulai proses: {$summaryText} dibagi menjadi {$totalBatches} batch.");

        $allGeneratedQuestions = [];
        $startTime = microtime(true);

        foreach ($batchList as $index => $batchItem) {
            $batchNum = $index + 1;
            $currentBatchCount = $batchItem['count'];
            $batchModuleCode = $batchItem['module_code'];
            $batchClusterId = $batchItem['cluster_id'];
            $batchPartType = $batchItem['part_type'] ?? $config['part_type'];
            $batchDomainIndex = $batchItem['domain_index'] ?? $index;

            if (!empty($batchModuleCode)) {
                $clusterLabel = "Target Modul: {$batchModuleCode}";
            } elseif (!empty($batchClusterId)) {
                $clusterLabel = "Target Klaster: {$batchClusterId}";
            } else {
                $clusterLabel = "Campuran";
            }

            $partLabel = ($batchPartType !== 'all') ? ' [' . strtoupper($batchPartType) . ']' : '';
            $domainInfo = $this->aiService->getAcademicDomain($batchDomainIndex);
            $domainLabel = " | Tema: {$domainInfo['name']}";

            $this->line('');
            $this->line("<fg=cyan;options=bold>▶ [Batch {$batchNum}/{$totalBatches}]</> Meminta {$currentBatchCount} soal ({$clusterLabel}{$partLabel}{$domainLabel}) ke model <fg=yellow>{$config['model']}</> ({$config['provider']})...");

            $attempts = $config['retries'];
            $success = false;
            $batchAccumulated = [];
            $lastRawOutput = null;
            $lastErrorMessage = null;

            while ($attempts > 0 && !$success) {
                try {
                    $attemptNumber = $config['retries'] - $attempts + 1;
                    $deficit = $currentBatchCount - count($batchAccumulated);

                    $batchResult = $this->aiService->generateQuestions([
                        'provider' => $config['provider'],
                        'model' => $config['model'],
                        'host' => $config['host'],
                        'count' => $deficit,
                        'part_type' => $batchPartType,
                        'cluster_id' => $batchClusterId,
                        'module_code' => $batchModuleCode,
                        'difficulty' => $config['difficulty'],
                        'save_to_db' => $saveToDb,
                        'batch_index' => $index,
                        'domain_index' => $batchDomainIndex,
                        'attempt' => $attemptNumber,
                        'previous_output' => $lastRawOutput,
                        'rejection_reason' => $lastErrorMessage,
                    ]);

                    foreach ($batchResult as $q) {
                        $batchAccumulated[] = $q;
                    }

                    if (count($batchAccumulated) >= $currentBatchCount) {
                        $success = true;
                    } else {
                        $discardedReasons = $this->aiService->getLastDiscardedReasons();
                        $reasonDetail = !empty($discardedReasons) ? "\nAlasan Penolakan: " . implode(' | ', $discardedReasons) : '';
                        throw new Exception(sprintf('Hanya %d dari %d soal valid yang berhasil diproses dari output model.%s', count($batchAccumulated), $currentBatchCount, $reasonDetail));
                    }
                } catch (Exception $e) {
                    $attempts--;
                    $lastRawOutput = $this->aiService->getLastRawOutput();
                    $lastErrorMessage = $e->getMessage();
                    $this->warn("  [PERINGATAN] Gagal (sisa percobaan: {$attempts}): " . $e->getMessage());
                    if ($attempts > 0) {
                        sleep(2);
                    }
                }
            }

            if (!$success && !empty($batchAccumulated)) {
                $success = true;
            }

            if ($success) {
                $actualGeneratedCount = count($batchAccumulated);
                $this->info("  <fg=green>✔ BERHASIL</>: {$actualGeneratedCount} soal berhasil digenerate!");
                $this->displayBatchTable($batchAccumulated);

                foreach ($batchAccumulated as $q) {
                    $allGeneratedQuestions[] = $q;
                }

                // Checkpoint save jika save ke JSON
                if ($saveToJson && $outputFile) {
                    $this->saveToJsonFile($outputFile, $allGeneratedQuestions);
                }
            } else {
                $this->error("  <fg=red>✘ GAGAL</>: Batch {$batchNum} dilewati setelah {$config['retries']}x percobaan.");
            }

            if ($batchNum < $totalBatches && $config['delay'] > 0) {
                $this->comment("  Menunggu jeda {$config['delay']} detik sebelum batch berikutnya...");
                sleep($config['delay']);
            }
        }

        $elapsed = round(microtime(true) - $startTime, 2);
        $this->printSummary($allGeneratedQuestions, $totalCount, $elapsed, $config);

        return Command::SUCCESS;
    }

    /**
     * Display a clean preview table of the generated questions in terminal.
     */
    protected function displayBatchTable(array $questions): void
    {
        $rows = [];
        foreach ($questions as $q) {
            $sentencePreview = mb_substr($q['sentence'], 0, 52);
            if (mb_strlen($q['sentence']) > 52) {
                $sentencePreview .= '...';
            }

            $rows[] = [
                strtoupper($q['type']),
                $q['module_code'] ?? '-',
                $sentencePreview,
                $q['correct_answer'] ?? $q['correct'] ?? '-',
                $q['trap_type'] ?? '-',
            ];
        }

        $this->table(['Part', 'Modul', 'Kalimat Soal', 'Kunci', 'Jebakan (Trap)'], $rows);
    }

    /**
     * Save generated questions to JSON file with directory creation.
     */
    protected function saveToJsonFile(string $filePath, array $questions): void
    {
        $dir = dirname($filePath);
        if (!File::isDirectory($dir)) {
            File::makeDirectory($dir, 0755, true);
        }

        $payload = [
            'generated_at' => date('Y-m-d H:i:s'),
            'total_questions' => count($questions),
            'questions' => $questions,
        ];

        File::put($filePath, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    /**
     * Print full statistics summary of the generation process.
     */
    protected function printSummary(array $questions, int $targetCount, float $elapsed, array $config): void
    {
        $totalSuccess = count($questions);
        $partACount = collect($questions)->where('type', 'part_a')->count();
        $partBCount = collect($questions)->where('type', 'part_b')->count();

        $this->line('');
        $this->line('<fg=cyan;options=bold>========================================================================</>');
        $this->line('<fg=green;options=bold>  PROSES GENERATE SOAL SELESAI                                          </>');
        $this->line('<fg=cyan;options=bold>========================================================================</>');
        $this->line("  Waktu Pengerjaan      : {$elapsed} detik");
        $this->line("  Total Berhasil Dibuat : <fg=green;options=bold>{$totalSuccess}</> dari {$targetCount} target");
        $this->line("  Komposisi             : Part A: {$partACount} butir | Part B: {$partBCount} butir");
        $this->line("  AI Provider Digunakan : " . strtoupper($config['provider']) . " ({$config['model']})");

        if (in_array($config['save'], ['db', 'both'])) {
            $totalInDb = ToeflQuestion::count();
            $this->line("  Status Database       : <fg=green>Tersimpan di tabel toefl_questions (Total di DB: {$totalInDb} soal)</>");
        }

        if (in_array($config['save'], ['json', 'both']) && !empty($config['output'])) {
            $this->line("  Status File JSON      : <fg=green>Tersimpan di {$config['output']}</>");
        }

        $this->line('<fg=cyan;options=bold>========================================================================</>');
        $this->line('');
    }
}
