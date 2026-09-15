<?php

namespace Database\Seeders;

use App\Models\ToeflSkill;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class ToeflSkillSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $theoryPath = base_path('data/toefl_theory_structure.json');

        if (!File::exists($theoryPath)) {
            return;
        }

        $theoryData = json_decode(File::get($theoryPath), true);
        $clusters = $theoryData['clusters'] ?? [];
        $order = 1;

        foreach ($clusters as $cluster) {
            $clusterId = $cluster['id'] ?? 1;
            $modules = $cluster['modules'] ?? [];

            foreach ($modules as $module) {
                ToeflSkill::updateOrCreate(
                    ['module_code' => $module['code']],
                    [
                        'section' => 'structure',
                        'cluster_id' => $clusterId,
                        'title' => $module['title'],
                        'subtitle' => $module['subtitle'] ?? null,
                        'formula' => $module['formula'] ?? null,
                        'trap' => $module['trap'] ?? null,
                        'triggers' => $module['triggers'] ?? [],
                        'description' => $module['elimination'] ?? null,
                        'sort_order' => $order++,
                    ]
                );
            }
        }
    }
}
