<?php

namespace Database\Seeders;

use App\Models\ToeflQuestion;
use App\Models\ToeflSkill;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class ToeflQuestionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Map module_code to skill_id
        $skillMap = ToeflSkill::pluck('id', 'module_code')->toArray();

        // 1. Bersihkan soal lama hasil generasi Ollama / AI legacy
        ToeflQuestion::where('ai_provider', 'ollama')
            ->orWhere(function ($query) {
                $query->where('is_ai_generated', true)
                      ->whereNull('ai_provider');
            })->delete();

        $files = [
            base_path('data/toefl_all_questions_export.json'),
        ];

        $importedIds = [];

        foreach ($files as $filePath) {
            if (!File::exists($filePath)) {
                continue;
            }

            $data = json_decode(File::get($filePath), true);
            $questions = $data['questions'] ?? [];

            foreach ($questions as $q) {
                $qId = $q['id'] ?? null;
                $moduleCode = $q['module_code'] ?? null;
                $skillId = $moduleCode ? ($skillMap[$moduleCode] ?? null) : ($q['skill_id'] ?? null);

                $matchAttributes = $qId ? ['id' => $qId] : [
                    'sentence' => $q['sentence'],
                    'type' => $q['type'] ?? 'part_a',
                ];

                $question = ToeflQuestion::updateOrCreate(
                    $matchAttributes,
                    [
                        'sentence' => $q['sentence'],
                        'type' => $q['type'] ?? 'part_a',
                        'skill_id' => $skillId,
                        'section' => $q['section'] ?? 'structure',
                        'cluster_id' => $q['cluster_id'] ?? null,
                        'module_code' => $moduleCode,
                        'options' => $q['options'] ?? $q['underlines'] ?? [],
                        'correct_answer' => $q['correct_answer'] ?? $q['correct'] ?? 'A',
                        'trap_type' => $q['trap_type'] ?? null,
                        'explanation' => $q['explanation'] ?? null,
                        'is_ai_generated' => $q['is_ai_generated'] ?? false,
                        'ai_provider' => $q['ai_provider'] ?? null,
                        'ai_model' => $q['ai_model'] ?? null,
                    ]
                );

                $importedIds[] = $question->id;
            }
        }

        // Hapus soal duplikat/lama yang tidak terdaftar lagi di file JSON
        if (!empty($importedIds)) {
            ToeflQuestion::whereNotIn('id', $importedIds)->delete();
        }
    }
}

