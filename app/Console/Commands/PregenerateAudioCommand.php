<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Symfony\Component\Process\Process;

class PregenerateAudioCommand extends Command
{
    protected $signature = 'audio:pregenerate 
                            {--dataset=all : Dataset yang akan di-generate (3000, 5000, c2, atau all)}
                            {--type=all : Tipe audio yang di-generate (words, sentences, atau all)}
                            {--accent=both : Pilihan aksen (us, uk, atau both)}
                            {--concurrency=25 : Jumlah koneksi paralel concurrent}
                            {--limit= : Batasi jumlah kata yang diproses (untuk pengujian)}';

    protected $description = 'Men-generate seluruh file audio MP3 pengucapan kata dan kalimat contoh offline ke storage lokal';

    public function handle(): int
    {
        $dataset = $this->option('dataset') ?? 'all';
        $type = $this->option('type') ?? 'all';
        $accent = $this->option('accent') ?? 'both';
        $concurrency = $this->option('concurrency') ?? '25';
        $limit = $this->option('limit');

        $this->info("=== Pre-generating Offline Audio Pronunciations ===");
        $this->line("Dataset     : <comment>{$dataset}</comment>");
        $this->line("Type        : <comment>{$type}</comment> (words / sentences / all)");
        $this->line("Accent      : <comment>{$accent}</comment>");
        $this->line("Concurrency : <comment>{$concurrency}</comment>");
        if ($limit) {
            $this->line("Limit       : <comment>{$limit}</comment> item");
        }
        $this->newLine();

        $scriptPath = base_path('scripts/generate_audio.py');
        if (! file_exists($scriptPath)) {
            $this->error("Script python tidak ditemukan di: {$scriptPath}");
            return Command::FAILURE;
        }

        $command = [
            'python',
            '-u',
            $scriptPath,
            '--dataset', $dataset,
            '--type', $type,
            '--accent', $accent,
            '--concurrency', (string) $concurrency,
        ];

        if ($limit) {
            $command[] = '--limit';
            $command[] = (string) $limit;
        }

        $process = new Process($command, base_path());
        $process->setTimeout(3600); // 1 jam timeout

        $process->run(function ($type, $buffer) {
            $this->output->write($buffer);
        });

        if (! $process->isSuccessful()) {
            $this->error('Terjadi kesalahan saat men-generate audio.');
            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }
}
