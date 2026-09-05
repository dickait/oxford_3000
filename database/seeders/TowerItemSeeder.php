<?php

namespace Database\Seeders;

use App\Models\TowerItem;
use Illuminate\Database\Seeder;

class TowerItemSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            // Consumables
            [
                'code' => 'potion_hp_small',
                'name' => 'Small Health Potion',
                'type' => 'consumable',
                'description' => 'Memulihkan 40 HP seketika saat berada di dungeon.',
                'price_coins' => 20,
                'effect_type' => 'heal',
                'effect_value' => 40,
                'icon_asset' => 'potion_red_small',
            ],
            [
                'code' => 'potion_hp_medium',
                'name' => 'Medium Health Potion',
                'type' => 'consumable',
                'description' => 'Memulihkan 80 HP seketika saat bertarung melawan monster/boss.',
                'price_coins' => 45,
                'effect_type' => 'heal',
                'effect_value' => 80,
                'icon_asset' => 'potion_red_medium',
            ],
            [
                'code' => 'freeze_scroll',
                'name' => 'Chrono Freeze Scroll',
                'type' => 'consumable',
                'description' => 'Membekukan dan menghentikan meteran serangan musuh selama 5 detik.',
                'price_coins' => 35,
                'effect_type' => 'freeze',
                'effect_value' => 5,
                'icon_asset' => 'scroll_blue',
            ],
            [
                'code' => 'clue_scroll',
                'name' => 'Rune of Clue',
                'type' => 'consumable',
                'description' => 'Membuka 2 huruf awal dari kata yang sedang dieja tanpa penalti damage.',
                'price_coins' => 25,
                'effect_type' => 'reveal',
                'effect_value' => 2,
                'icon_asset' => 'scroll_yellow',
            ],
            [
                'code' => 'power_surge',
                'name' => 'Elixir of Power Surge',
                'type' => 'consumable',
                'description' => 'Serangan mantra kosakata berikutnya menghasilkan 2x lipat damage.',
                'price_coins' => 50,
                'effect_type' => 'buff_atk',
                'effect_value' => 2,
                'icon_asset' => 'potion_purple',
            ],

            // Equipments (Weapons & Armors)
            [
                'code' => 'wooden_wand',
                'name' => 'Apprentice Wand',
                'type' => 'equipment',
                'description' => 'Tongkat sihir pemula yang menambah +10 ATK pada setiap mantra.',
                'price_coins' => 100,
                'effect_type' => 'buff_atk',
                'effect_value' => 10,
                'icon_asset' => 'wand_wood',
            ],
            [
                'code' => 'iron_sword',
                'name' => 'Spellblade Iron Sword',
                'type' => 'equipment',
                'description' => 'Pedang besi bertuah yang menambah +20 ATK mantra.',
                'price_coins' => 250,
                'effect_type' => 'buff_atk',
                'effect_value' => 20,
                'icon_asset' => 'sword_iron',
            ],
            [
                'code' => 'leather_armor',
                'name' => 'Leather Robe',
                'type' => 'equipment',
                'description' => 'Jubah kulit yang menyerap damage musuh (+5 DEF).',
                'price_coins' => 120,
                'effect_type' => 'buff_def',
                'effect_value' => 5,
                'icon_asset' => 'armor_leather',
            ],
            [
                'code' => 'iron_armor',
                'name' => 'Knight Plate Armor',
                'type' => 'equipment',
                'description' => 'Zirah besi pelindung tangguh (+12 DEF).',
                'price_coins' => 300,
                'effect_type' => 'buff_def',
                'effect_value' => 12,
                'icon_asset' => 'armor_iron',
            ],

            // Key Items
            [
                'code' => 'boss_key',
                'name' => 'Boss Chamber Key',
                'type' => 'key',
                'description' => 'Kunci emas segel untuk membuka gerbang pertarungan Raid Boss.',
                'price_coins' => 0,
                'effect_type' => null,
                'effect_value' => 0,
                'icon_asset' => 'key_gold',
            ],
        ];

        foreach ($items as $item) {
            TowerItem::updateOrCreate(['code' => $item['code']], $item);
        }
    }
}
