<?php

namespace Database\Seeders;

use App\Models\DungeonFloor;
use Illuminate\Database\Seeder;

class DungeonFloorSeeder extends Seeder
{
    public function run(): void
    {
        // Floor 0: Safe Hub (City - Lexicon Haven)
        DungeonFloor::updateOrCreate(
            ['floor_number' => 0],
            [
                'name' => 'Lexicon Haven (City Hub)',
                'recommended_cefr' => 'A1',
                'total_camps' => 0,
                'camps_config' => [],
                'boss_name' => null,
                'boss_hp' => null,
                'boss_atk' => null,
                'boss_attack_interval_sec' => 0,
                'boss_sprite' => null,
                'reward_xp' => 0,
                'reward_coins' => 0,
            ]
        );

        // Floors 1 to 10: Greenwood Dungeon (Novice / Beginner A1-A2)
        $floorThemes = [
            1 => ['name' => 'Greenwood Outskirts - Floor 1', 'cefr' => 'A1', 'base_hp' => 60, 'base_atk' => 8, 'boss' => null],
            2 => ['name' => 'Greenwood Glade - Floor 2', 'cefr' => 'A1', 'base_hp' => 75, 'base_atk' => 9, 'boss' => null],
            3 => ['name' => 'Mossy Thicket - Floor 3', 'cefr' => 'A1', 'base_hp' => 90, 'base_atk' => 10, 'boss' => null],
            4 => ['name' => 'Overgrown Trail - Floor 4', 'cefr' => 'A1', 'base_hp' => 105, 'base_atk' => 11, 'boss' => null],
            5 => ['name' => 'Verdant Hollow - Floor 5', 'cefr' => 'A1', 'base_hp' => 120, 'base_atk' => 12, 'boss' => 'Forest Alpha Wolf'],
            6 => ['name' => 'Deepwood Cavern - Floor 6', 'cefr' => 'A2', 'base_hp' => 135, 'base_atk' => 13, 'boss' => null],
            7 => ['name' => 'Bramble Maze - Floor 7', 'cefr' => 'A2', 'base_hp' => 150, 'base_atk' => 14, 'boss' => null],
            8 => ['name' => 'Ancient Stump Den - Floor 8', 'cefr' => 'A2', 'base_hp' => 170, 'base_atk' => 15, 'boss' => null],
            9 => ['name' => 'Whispering Canopy - Floor 9', 'cefr' => 'A2', 'base_hp' => 190, 'base_atk' => 16, 'boss' => null],
            10 => ['name' => 'Heart of the Forest - Floor 10', 'cefr' => 'A2', 'base_hp' => 220, 'base_atk' => 18, 'boss' => 'The Slime King'],
        ];

        foreach ($floorThemes as $floorNum => $data) {
            $camps = [
                [
                    'id' => 'camp_1',
                    'name' => 'Slime Puddle',
                    'monster_type' => 'slime_green',
                    'hp' => $data['base_hp'],
                    'atk' => $data['base_atk'],
                    'drop_item' => 'potion_hp_small',
                ],
                [
                    'id' => 'camp_2',
                    'name' => 'Forest Bat Roost',
                    'monster_type' => 'bat_cave',
                    'hp' => (int) ($data['base_hp'] * 1.1),
                    'atk' => (int) ($data['base_atk'] * 1.1),
                    'drop_item' => 'clue_scroll',
                ],
                [
                    'id' => 'camp_3',
                    'name' => 'Goblin Scribbler Camp',
                    'monster_type' => 'goblin_scout',
                    'hp' => (int) ($data['base_hp'] * 1.25),
                    'atk' => (int) ($data['base_atk'] * 1.2),
                    'drop_item' => 'freeze_scroll',
                ],
                [
                    'id' => 'camp_4',
                    'name' => 'Woodland Sentinel Post',
                    'monster_type' => 'wolf_woodland',
                    'hp' => (int) ($data['base_hp'] * 1.4),
                    'atk' => (int) ($data['base_atk'] * 1.3),
                    'drop_item' => 'boss_key',
                ],
            ];

            $bossName = $data['boss'];
            $bossHp = $bossName ? ($floorNum === 10 ? 800 : 450) : null;
            $bossAtk = $bossName ? ($floorNum === 10 ? 30 : 20) : null;
            $bossSprite = $bossName ? ($floorNum === 10 ? 'boss_slime_king' : 'boss_alpha_wolf') : null;

            DungeonFloor::updateOrCreate(
                ['floor_number' => $floorNum],
                [
                    'name' => $data['name'],
                    'recommended_cefr' => $data['cefr'],
                    'total_camps' => 4,
                    'camps_config' => $camps,
                    'boss_name' => $bossName,
                    'boss_hp' => $bossHp,
                    'boss_atk' => $bossAtk,
                    'boss_attack_interval_sec' => $bossName ? 6 : 8,
                    'boss_sprite' => $bossSprite,
                    'reward_xp' => 40 + ($floorNum * 10),
                    'reward_coins' => 20 + ($floorNum * 5),
                ]
            );
        }
    }
}
