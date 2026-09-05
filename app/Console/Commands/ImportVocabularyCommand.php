<?php

namespace App\Console\Commands;

use App\Models\Word;
use App\Models\WordSense;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class ImportVocabularyCommand extends Command
{
    protected $signature = 'vocabulary:import {file? : Path ke file JSON yang akan diimport} {--truncate : Kosongkan tabel words & word_senses sebelum import}';

    protected $description = 'Mengimpor dataset kosakata Oxford 3000 ke database PostgreSQL';

    public function handle(): int
    {
        $filePath = $this->argument('file');

        if (! $filePath) {
            // Cek file enriched lengkap dari workstation terlebih dahulu, jika belum ada gunakan sample
            if (File::exists(base_path('data/oxford_3000_enriched.json'))) {
                $filePath = base_path('data/oxford_3000_enriched.json');
            } elseif (File::exists(base_path('data/oxford_3000_sample_enriched.json'))) {
                $filePath = base_path('data/oxford_3000_sample_enriched.json');
            } else {
                $filePath = base_path('data/oxford_3000_extracted.json');
            }
        } else {
            if (! str_starts_with($filePath, '/') && ! preg_match('/^[a-zA-Z]:[\\\\\/]/', $filePath)) {
                $filePath = base_path($filePath);
            }
        }

        if (! File::exists($filePath)) {
            $this->error("File tidak ditemukan: {$filePath}");
            return Command::FAILURE;
        }

        $this->info("Membaca file data: {$filePath}");
        $jsonContent = File::get($filePath);
        $entries = json_decode($jsonContent, true);

        if (! is_array($entries)) {
            $this->error('File JSON tidak valid atau bukan berupa array.');
            return Command::FAILURE;
        }

        $totalEntries = count($entries);
        $this->info("Ditemukan {$totalEntries} kata untuk diimpor.");

        if ($this->option('truncate')) {
            if ($this->confirm('Apakah Anda yakin ingin mengosongkan tabel words dan word_senses?')) {
                WordSense::truncate();
                Word::truncate();
                $this->warn('Tabel words dan word_senses telah dikosongkan.');
            }
        }

        $this->output->progressStart($totalEntries);
        $totalSenses = 0;

        DB::beginTransaction();

        try {
            foreach ($entries as $entry) {
                $headword = $entry['headword'] ?? $entry['clean_word'] ?? null;
                if (! $headword) {
                    continue;
                }
                $cleanWord = $entry['clean_word'] ?? $headword;

                // Update atau buat Word
                $word = Word::updateOrCreate(
                    [
                        'headword' => $headword,
                        'clarification' => $entry['clarification'] ?? null,
                    ],
                    [
                        'clean_word' => $cleanWord,
                        'raw_text' => $entry['raw_text'] ?? null,
                        'ipa' => $entry['ipa'] ?? null,
                        'pronunciation_id' => $entry['pronunciation_id'] ?? $entry['pronunciation'] ?? null,
                    ]
                );

                if (! empty($entry['senses']) && is_array($entry['senses'])) {
                    foreach ($entry['senses'] as $senseData) {
                        $pos = $senseData['pos'] ?? 'unknown';
                        $cefr = $senseData['cefr'] ?? 'B1';
                        $exampleId = $senseData['example_id'] ?? '';
                        if ($exampleId && str_contains(strtolower($exampleId), 'contoh kalimat untuk')) {
                            $exampleId = '';
                        }

                        WordSense::updateOrCreate(
                            [
                                'word_id' => $word->id,
                                'pos' => $pos,
                                'cefr' => $cefr,
                            ],
                            [
                                'meaning_id' => $senseData['meaning_id'] ?? "arti {$word->clean_word}",
                                'definition_id' => $senseData['definition_id'] ?? null,
                                'example_en' => $senseData['example_en'] ?? "Example sentence for {$word->clean_word}.",
                                'example_id' => $exampleId,
                            ]
                        );
                        $totalSenses++;
                    }
                }

                $this->output->progressAdvance();
            }

            DB::commit();
            $this->output->progressFinish();

            $this->newLine();
            $this->info("✓ BERHASIL: {$totalEntries} kata dan {$totalSenses} senses berhasil diimpor ke database!");

            return Command::SUCCESS;
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->output->progressFinish();
            $this->error('Terjadi kesalahan saat import data: ' . $e->getMessage());

            return Command::FAILURE;
        }
    }
}
