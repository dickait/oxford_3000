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
        User::updateOrCreate(
            ['email' => 'dickaariptian@gmail.com'],
            [
                'name' => 'Dicka Ariptian',
                'role' => User::ROLE_SUPER_ADMIN,
                'password' => bcrypt('password'),
                'security_question' => 'Di kota mana kamu dilahirkan?',
                'security_answer' => bcrypt('jakarta'),
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'role' => User::ROLE_USER,
                'password' => bcrypt('password'),
                'security_question' => 'Apa nama hewan peliharaan pertamamu?',
                'security_answer' => bcrypt('kucing'),
                'is_active' => true,
                'email_verified_at' => now(),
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
