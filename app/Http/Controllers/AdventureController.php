<?php

namespace App\Http\Controllers;

use App\Models\WordSense;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdventureController extends Controller
{
    /**
     * Tampilkan halaman 3D Vocab Adventure: Tower of Words (Lantai 0: Kota Lexicon Haven).
     */
    public function index(Request $request): Response
    {
        $user = $request->user();
        $currentLevel = $user->level ?? 1;
        $currentXp = $user->xp ?? 0;

        // Atribut Karakter RPG
        $player = [
            'name' => $user->name,
            'level' => $currentLevel,
            'xp' => $currentXp,
            'hp' => 100,
            'max_hp' => 100,
            'atk' => 25 + ($currentLevel * 2),
            'def' => 10 + $currentLevel,
            'coins' => (int) round($currentXp * 0.4) + 150, // Starter wallet balance
            'quick_slots' => [
                ['id' => 1, 'code' => 'potion_hp', 'name' => 'Health Potion', 'icon' => '❤️', 'count' => 3, 'effect' => '+50 HP'],
                ['id' => 2, 'code' => 'scroll_freeze', 'name' => 'Time Freeze', 'icon' => '❄️', 'count' => 1, 'effect' => 'Freeze 5s'],
                ['id' => 3, 'code' => 'rune_clue', 'name' => 'Rune of Clue', 'icon' => '🔎', 'count' => 2, 'effect' => 'Reveal 2 letters'],
            ],
            'active_buffs' => [
                ['code' => 'haven_blessing', 'name' => 'Haven Blessing', 'icon' => '✨', 'desc' => '+10% EXP Gain'],
            ],
        ];

        // Konfigurasi Menara 100 Lantai & Checkpoints
        $tower = [
            'current_floor' => 0,
            'max_unlocked_floor' => 10,
            'checkpoints' => [
                ['floor' => 1, 'name' => 'Slime Cavern', 'cefr' => 'A1', 'camps' => 4, 'is_unlocked' => true],
                ['floor' => 10, 'name' => 'Forest of Echoes', 'cefr' => 'A2', 'camps' => 4, 'is_unlocked' => true],
                ['floor' => 20, 'name' => 'Goblin Bastion', 'cefr' => 'B1', 'camps' => 5, 'is_unlocked' => false],
                ['floor' => 50, 'name' => 'Ancient Crypt of Lexis', 'cefr' => 'B2', 'camps' => 6, 'is_unlocked' => false],
                ['floor' => 75, 'name' => 'Obsidian Spire', 'cefr' => 'C1', 'camps' => 7, 'is_unlocked' => false],
                ['floor' => 100, 'name' => 'Apex of the Lexicon Titan', 'cefr' => 'C2', 'camps' => 8, 'is_unlocked' => false],
            ],
        ];

        // Fasilitas Kota Aman (Lantai 0: Lexicon Haven)
        $town = [
            'name' => 'Lexicon Haven',
            'subtitle' => 'Kota Aman Lantai 0',
            'facilities' => [
                [
                    'id' => 'alchemist',
                    'name' => 'Alchemist Shop',
                    'npc_name' => 'Master Eldrin',
                    'icon' => '🧪',
                    'tagline' => 'Toko Ramuan & Gulungan Sihir',
                    'description' => 'Sediakan perbekalan ramuan pemulih HP, gulungan pembeku waktu, dan rune pembuka huruf untuk ekspedisi menara.',
                    'items' => [
                        ['id' => 1, 'code' => 'potion_hp', 'name' => 'Health Potion', 'icon' => '❤️', 'price' => 50, 'effect' => 'Memulihkan 50 HP seketika'],
                        ['id' => 2, 'code' => 'scroll_freeze', 'name' => 'Time Freeze Scroll', 'icon' => '❄️', 'price' => 75, 'effect' => 'Menghentikan serangan musuh selama 5 detik'],
                        ['id' => 3, 'code' => 'rune_clue', 'name' => 'Rune of Clue', 'icon' => '🔎', 'price' => 40, 'effect' => 'Membuka 2 huruf awal tanpa penalti skor'],
                    ],
                ],
                [
                    'id' => 'blacksmith',
                    'name' => 'Blacksmith Forge',
                    'npc_name' => 'Goran Ironbreaker',
                    'icon' => '⚒️',
                    'tagline' => 'Bengkel Tempa Senjata & Zirah',
                    'description' => 'Tempa bilah pedang rune dan perisai mythril untuk menambah kekuatan serangan mantra dan pertahanan diri.',
                    'upgrades' => [
                        ['id' => 'weapon', 'name' => 'Runic Blade (+10 ATK)', 'cost' => 120, 'current_level' => 1, 'stat' => '+10 ATK'],
                        ['id' => 'armor', 'name' => 'Mythril Shield (+5 DEF)', 'cost' => 100, 'current_level' => 1, 'stat' => '+5 DEF'],
                    ],
                ],
                [
                    'id' => 'sanctuary',
                    'name' => 'LexiDex Sanctuary',
                    'npc_name' => 'High Priestess Lyra',
                    'icon' => '📚',
                    'tagline' => 'Kuil Meditasi Kosakata',
                    'description' => 'Tinjau kata-kata yang sempat salah pasca ekspedisi menara dan aktifkan aura pembalasan dendam.',
                    'buff_offered' => [
                        'code' => 'revenge_aura',
                        'name' => 'Revenge Aura',
                        'icon' => '⚡',
                        'effect' => '+15% Attack Power pada ekspedisi lantai berikutnya',
                    ],
                ],
                [
                    'id' => 'gate',
                    'name' => 'Gerbang Menara 100 Lantai',
                    'npc_name' => 'Gatekeeper Vael',
                    'icon' => '🚪',
                    'tagline' => 'Pintu Ekspedisi Menara',
                    'description' => 'Pilih lantai dungeon tujuan dan mulailah pertarungan kosakata.',
                ],
            ],
        ];

        return Inertia::render('Adventure/Index', [
            'player' => $player,
            'tower' => $tower,
            'town' => $town,
        ]);
    }

    /**
     * API untuk mengambil data konfigurasi dan kosakata lantai tertentu.
     */
    public function getFloorData(int $floor): JsonResponse
    {
        if ($floor === 0) {
            return response()->json([
                'success' => true,
                'floor' => 0,
                'type' => 'town',
                'name' => 'Lexicon Haven',
            ]);
        }

        // Tentukan level CEFR berdasarkan nomor lantai
        $cefr = 'A1';
        if ($floor > 75) {
            $cefr = 'C1';
        } elseif ($floor > 50) {
            $cefr = 'B2';
        } elseif ($floor > 20) {
            $cefr = 'B1';
        } elseif ($floor > 10) {
            $cefr = 'A2';
        }

        $campsCount = min(8, max(4, (int) round(4 + ($floor / 20))));

        // Ambil sampel kata untuk lantai ini
        $words = WordSense::with('word')
            ->where('cefr', $cefr)
            ->inRandomOrder()
            ->take(15)
            ->get()
            ->filter(fn ($s) => !empty($s->word?->clean_word) && strlen(trim($s->word->clean_word)) >= 3)
            ->map(fn ($s) => [
                'id' => $s->id,
                'word' => strtoupper(trim($s->word->clean_word)),
                'headword' => $s->word->headword,
                'cefr' => $s->cefr,
                'pos' => $s->pos,
                'meaning' => $s->meaning_id,
                'definition' => $s->definition_id,
            ])
            ->values();

        return response()->json([
            'success' => true,
            'floor' => $floor,
            'type' => 'dungeon',
            'recommended_cefr' => $cefr,
            'total_camps' => $campsCount,
            'words' => $words,
        ]);
    }

    /**
     * Render halaman dungeon 3D untuk lantai tertentu (Inertia page).
     */
    public function enterFloor(Request $request, int $floor): Response
    {
        if ($floor < 1 || $floor > 100) {
            abort(404);
        }

        $user = $request->user();
        $currentLevel = $user->level ?? 1;
        $currentXp = $user->xp ?? 0;

        $player = [
            'name' => $user->name,
            'level' => $currentLevel,
            'xp' => $currentXp,
            'hp' => 100,
            'max_hp' => 100,
            'atk' => 25 + ($currentLevel * 2),
            'def' => 10 + $currentLevel,
            'coins' => (int) round($currentXp * 0.4) + 150,
            'quick_slots' => [
                ['id' => 1, 'code' => 'potion_hp', 'name' => 'Health Potion', 'icon' => '❤️', 'count' => 3, 'effect' => '+50 HP'],
                ['id' => 2, 'code' => 'scroll_freeze', 'name' => 'Time Freeze', 'icon' => '❄️', 'count' => 1, 'effect' => 'Freeze 5s'],
                ['id' => 3, 'code' => 'rune_clue', 'name' => 'Rune of Clue', 'icon' => '🔎', 'count' => 2, 'effect' => 'Reveal 2 letters'],
            ],
        ];

        // CEFR tier by floor
        $cefr = 'A1';
        if ($floor > 75) {
            $cefr = 'C1';
        } elseif ($floor > 50) {
            $cefr = 'B2';
        } elseif ($floor > 20) {
            $cefr = 'B1';
        } elseif ($floor > 10) {
            $cefr = 'A2';
        }

        $campsCount = min(8, max(4, (int) round(4 + ($floor / 20))));

        // Boss configuration per tier
        $bosses = [
            'A1' => ['name' => 'Slime King', 'hp' => 300, 'atk' => 12, 'atb_interval' => 8],
            'A2' => ['name' => 'Forest Guardian', 'hp' => 500, 'atk' => 18, 'atb_interval' => 7],
            'B1' => ['name' => 'Goblin Chieftain', 'hp' => 800, 'atk' => 25, 'atb_interval' => 6],
            'B2' => ['name' => 'Lexicon Golem', 'hp' => 1200, 'atk' => 35, 'atb_interval' => 5],
            'C1' => ['name' => 'Void Stalker', 'hp' => 1800, 'atk' => 45, 'atb_interval' => 4],
        ];

        $boss = $bosses[$cefr] ?? $bosses['A1'];

        // Monster types per tier
        $monsterPool = [
            'A1' => ['Slime', 'Bat', 'Rat', 'Beetle'],
            'A2' => ['Wolf', 'Spider', 'Snake', 'Imp'],
            'B1' => ['Goblin', 'Skeleton', 'Wraith', 'Troll'],
            'B2' => ['Golem', 'Drake', 'Shade', 'Chimera'],
            'C1' => ['Fiend', 'Lich', 'Wyvern', 'Revenant'],
        ];
        $monsters = $monsterPool[$cefr] ?? $monsterPool['A1'];

        // Generate camp configs
        $camps = [];
        for ($i = 1; $i <= $campsCount; $i++) {
            $camps[] = [
                'id' => "camp_{$i}",
                'monster_name' => $monsters[($i - 1) % count($monsters)],
                'monster_hp' => 80 + ($floor * 3) + ($i * 10),
                'monster_atk' => 8 + ($floor / 5) + $i,
                'atb_interval' => max(4, 10 - ($floor / 20)),
                'is_boss_key_holder' => $i === $campsCount,
                'cleared' => false,
            ];
        }

        // Vocabulary words for this floor
        $words = WordSense::with('word')
            ->where('cefr', $cefr)
            ->inRandomOrder()
            ->take($campsCount * 3 + 5)
            ->get()
            ->filter(fn ($s) => !empty($s->word?->clean_word) && strlen(trim($s->word->clean_word)) >= 3)
            ->map(fn ($s) => [
                'id' => $s->id,
                'word' => strtoupper(trim($s->word->clean_word)),
                'headword' => $s->word->headword,
                'cefr' => $s->cefr,
                'pos' => $s->pos,
                'meaning' => $s->meaning_id,
                'definition' => $s->definition_id,
            ])
            ->values();

        return Inertia::render('Adventure/Dungeon', [
            'floor' => $floor,
            'cefr' => $cefr,
            'player' => $player,
            'camps' => $camps,
            'boss' => $boss,
            'words' => $words,
            'totalCamps' => $campsCount,
        ]);
    }
}
