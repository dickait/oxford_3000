<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'password' => bcrypt('password'),
            ]
        );

        // Import Oxford 3000
        if (file_exists(base_path('data/oxford_3000_enriched.json'))) {
            $this->command?->info('Mengimpor kosakata Oxford 3000...');
            $this->command?->call('vocabulary:import', ['file' => 'data/oxford_3000_enriched.json']);
        } elseif (file_exists(base_path('data/oxford_3000_sample_enriched.json'))) {
            $this->command?->info('Mengimpor sample kosakata Oxford 3000...');
            $this->command?->call('vocabulary:import', ['file' => 'data/oxford_3000_sample_enriched.json']);
        }

        // Import Oxford 5000
        if (file_exists(base_path('data/oxford_5000_enriched.json'))) {
            $this->command?->info('Mengimpor kosakata Oxford 5000...');
            $this->command?->call('vocabulary:import', ['file' => 'data/oxford_5000_enriched.json']);
        }

        // Seed TOEFL Skills and Questions
        $this->call([
            ToeflSkillSeeder::class,
            ToeflQuestionSeeder::class,
        ]);
    }
}
