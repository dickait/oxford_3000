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
        $practicePath = base_path('data/toefl_practice_structure.json');

        if (!File::exists($practicePath)) {
            return;
        }

        $practiceData = json_decode(File::get($practicePath), true);
        $questions = $practiceData['questions'] ?? [];

        // Map module_code to skill_id
        $skillMap = ToeflSkill::pluck('id', 'module_code')->toArray();

        foreach ($questions as $q) {
            $moduleCode = $q['module_code'] ?? null;
            $skillId = $moduleCode ? ($skillMap[$moduleCode] ?? null) : null;

            ToeflQuestion::updateOrCreate(
                [
                    'sentence' => $q['sentence'],
                    'type' => $q['type'] ?? 'part_a',
                ],
                [
                    'skill_id' => $skillId,
                    'section' => 'structure',
                    'cluster_id' => $q['cluster_id'] ?? null,
                    'module_code' => $moduleCode,
                    'options' => $q['options'] ?? $q['underlines'] ?? [],
                    'correct_answer' => $q['correct'] ?? 'A',
                    'trap_type' => $q['trap_type'] ?? null,
                    'explanation' => $q['explanation'] ?? null,
                    'is_ai_generated' => false,
                ]
            );
        }
    }
}
