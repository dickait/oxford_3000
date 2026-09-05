<?php

namespace App\Http\Controllers;

use App\Models\DungeonFloor;
use App\Models\TowerItem;
use App\Models\UserTowerInventory;
use App\Models\UserTowerProgress;
use App\Models\Word;
use App\Models\WordSense;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TowerMapController extends Controller
{
    /**
     * Main router: redirects to City Hub or current floor map.
     */
    public function index(Request $request): RedirectResponse
    {
        $user = $request->user();
        $progress = $user->getOrCreateTowerProgress();

        if ($progress->current_floor === 0) {
            return redirect()->route('tower.city');
        }

        return redirect()->route('tower.floor', ['floor' => $progress->current_floor]);
    }

    /**
     * Render Floor 0: Safe Hub (City of Lexicon Haven).
     */
    public function city(Request $request): Response
    {
        $user = $request->user();
        $progress = $user->getOrCreateTowerProgress();

        // City Shop Items (Consumables & Equipments)
        $shopItems = TowerItem::where('type', '!=', 'key')
            ->where('price_coins', '>', 0)
            ->get()
            ->map(fn ($item) => [
                'id' => $item->id,
                'code' => $item->code,
                'name' => $item->name,
                'type' => $item->type,
                'description' => $item->description,
                'price_coins' => $item->price_coins,
                'effect_type' => $item->effect_type,
                'effect_value' => $item->effect_value,
                'icon_asset' => $item->icon_asset,
            ]);

        // User Inventory in City
        $inventory = UserTowerInventory::with('item')
            ->where('user_id', $user->id)
            ->where('quantity', '>', 0)
            ->get()
            ->map(fn ($inv) => [
                'id' => $inv->id,
                'item_id' => $inv->item_id,
                'name' => $inv->item->name,
                'code' => $inv->item->code,
                'type' => $inv->item->type,
                'quantity' => $inv->quantity,
                'is_equipped' => $inv->is_equipped,
                'quick_slot' => $inv->quick_slot,
                'effect_type' => $inv->item->effect_type,
                'effect_value' => $inv->item->effect_value,
            ]);

        // Failed words for Sanctuary review & Revenge Buff
        $failedWordIds = $progress->failed_words_cache ?? [];
        $failedWords = Word::with('senses')
            ->whereIn('id', $failedWordIds)
            ->get()
            ->map(fn ($w) => [
                'id' => $w->id,
                'headword' => $w->headword,
                'meaning' => $w->senses->first()?->meaning_id ?? '-',
                'cefr' => $w->senses->first()?->cefr ?? 'A1',
            ]);

        // Checkpoints available (every 10 floors up to max unlocked)
        $checkpoints = [];
        $maxUnlocked = max(1, $progress->max_unlocked_floor);
        for ($f = 1; $f <= $maxUnlocked; $f++) {
            if ($f === 1 || $f % 10 === 0 || $f === $maxUnlocked) {
                $checkpoints[] = $f;
            }
        }
        $checkpoints = array_values(array_unique($checkpoints));

        return Inertia::render('Tower/CityHub', [
            'player' => [
                'name' => $user->name,
                'level' => $user->level,
                'coins' => $user->coins,
                'current_hp' => $progress->player_current_hp,
                'max_hp' => $progress->base_max_hp,
                'atk_bonus' => $progress->stat_atk_bonus,
                'def_bonus' => $progress->stat_def_bonus,
                'current_floor' => $progress->current_floor,
                'max_unlocked_floor' => $progress->max_unlocked_floor,
                'active_buffs' => $progress->active_buffs ?? [],
            ],
            'shop_items' => $shopItems,
            'inventory' => $inventory,
            'failed_words' => $failedWords,
            'checkpoints' => $checkpoints,
        ]);
    }

    /**
     * Render 8-Bit Dungeon Floor Map page.
     */
    public function floorMap(Request $request, int $floor): Response|RedirectResponse
    {
        $user = $request->user();
        $progress = $user->getOrCreateTowerProgress();

        if ($floor === 0) {
            return redirect()->route('tower.city');
        }

        $dungeonFloor = DungeonFloor::where('floor_number', $floor)->first()
            ?? DungeonFloor::where('floor_number', 1)->firstOrFail();

        // Ensure current floor is updated if user navigates
        if ($progress->current_floor !== $floor) {
            $progress->current_floor = $floor;
            $progress->save();
        }

        // Quick slot items
        $quickItems = UserTowerInventory::with('item')
            ->where('user_id', $user->id)
            ->whereNotNull('quick_slot')
            ->where('quantity', '>', 0)
            ->orderBy('quick_slot')
            ->get()
            ->map(fn ($inv) => [
                'inventory_id' => $inv->id,
                'name' => $inv->item->name,
                'effect_type' => $inv->item->effect_type,
                'quantity' => $inv->quantity,
                'quick_slot' => $inv->quick_slot,
            ]);

        // Mystery Chest Anagram Riddle
        $chestWordSense = WordSense::with('word')
            ->where('cefr', $dungeonFloor->recommended_cefr)
            ->inRandomOrder()
            ->first();

        $anagramData = null;
        if ($chestWordSense) {
            $headword = strtoupper($chestWordSense->word->headword);
            $scrambled = str_shuffle($headword);
            while ($scrambled === $headword && strlen($headword) > 1) {
                $scrambled = str_shuffle($headword);
            }
            $anagramData = [
                'sense_id' => $chestWordSense->id,
                'scrambled' => $scrambled,
                'meaning' => $chestWordSense->meaning_id,
                'length' => strlen($headword),
            ];
        }

        return Inertia::render('Tower/DungeonFloorMap', [
            'floor' => $dungeonFloor,
            'player' => [
                'current_hp' => $progress->player_current_hp,
                'max_hp' => $progress->base_max_hp,
                'atk_bonus' => $progress->stat_atk_bonus,
                'def_bonus' => $progress->stat_def_bonus,
                'coins' => $user->coins,
                'active_buffs' => $progress->active_buffs ?? [],
                'cleared_camps' => $progress->cleared_camps ?? [],
                'has_boss_key' => $progress->has_boss_key,
            ],
            'quick_items' => $quickItems,
            'mystery_chest' => $anagramData,
        ]);
    }

    /**
     * Buy item at Alchemist Shop.
     */
    public function buyItem(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'item_id' => 'required|integer|exists:tower_items,id',
            'quantity' => 'integer|min:1|max:99',
        ]);

        $user = $request->user();
        $item = TowerItem::findOrFail($validated['item_id']);
        $qty = $validated['quantity'] ?? 1;
        $totalCost = $item->price_coins * $qty;

        if ($user->coins < $totalCost) {
            return response()->json([
                'success' => false,
                'message' => 'Koin tidak mencukupi untuk membeli item ini.',
            ], 422);
        }

        $user->coins -= $totalCost;
        $user->save();

        $inventory = UserTowerInventory::firstOrCreate(
            ['user_id' => $user->id, 'item_id' => $item->id],
            ['quantity' => 0]
        );
        $inventory->quantity += $qty;

        // Auto assign to empty quick slot (1..3) if consumable
        if ($item->type === 'consumable' && empty($inventory->quick_slot)) {
            $usedSlots = UserTowerInventory::where('user_id', $user->id)
                ->whereNotNull('quick_slot')
                ->pluck('quick_slot')
                ->toArray();

            for ($slot = 1; $slot <= 3; $slot++) {
                if (!in_array($slot, $usedSlots, true)) {
                    $inventory->quick_slot = $slot;
                    break;
                }
            }
        }
        $inventory->save();

        return response()->json([
            'success' => true,
            'message' => "Berhasil membeli {$qty}x {$item->name}!",
            'remaining_coins' => $user->coins,
            'inventory_item' => [
                'id' => $inventory->id,
                'name' => $item->name,
                'quantity' => $inventory->quantity,
                'quick_slot' => $inventory->quick_slot,
            ],
        ]);
    }

    /**
     * Upgrade ATK / DEF at Blacksmith Forge.
     */
    public function upgradeStat(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'stat_type' => 'required|in:atk,def',
        ]);

        $user = $request->user();
        $progress = $user->getOrCreateTowerProgress();

        $statType = $validated['stat_type'];
        $currentStat = $statType === 'atk' ? $progress->stat_atk_bonus : $progress->stat_def_bonus;

        // Cost formula: 100 + (currentStat * 50)
        $cost = 100 + ($currentStat * 50);

        if ($user->coins < $cost) {
            return response()->json([
                'success' => false,
                'message' => "Koin tidak cukup! Membutuhkan {$cost} koin.",
            ], 422);
        }

        $user->coins -= $cost;
        $user->save();

        if ($statType === 'atk') {
            $progress->stat_atk_bonus += 5;
        } else {
            $progress->stat_def_bonus += 3;
        }
        $progress->save();

        return response()->json([
            'success' => true,
            'message' => "Upgrade berhasil! " . ($statType === 'atk' ? "+5 ATK" : "+3 DEF"),
            'remaining_coins' => $user->coins,
            'stat_atk_bonus' => $progress->stat_atk_bonus,
            'stat_def_bonus' => $progress->stat_def_bonus,
            'next_cost' => 100 + (($statType === 'atk' ? $progress->stat_atk_bonus : $progress->stat_def_bonus) * 50),
        ]);
    }

    /**
     * Activate Revenge Buff (+15% ATK) in Sanctuary after reviewing failed words.
     */
    public function activateRevenge(Request $request): JsonResponse
    {
        $user = $request->user();
        $progress = $user->getOrCreateTowerProgress();

        $buffs = $progress->active_buffs ?? [];
        $buffs['atk_multiplier'] = 1.15;
        $buffs['revenge_aura'] = true;

        $progress->active_buffs = $buffs;
        $progress->clearFailedWords();
        $progress->save();

        return response()->json([
            'success' => true,
            'message' => 'Revenge Aura (+15% ATK) aktif untuk ekspedisi berikutnya!',
            'active_buffs' => $progress->active_buffs,
        ]);
    }

    /**
     * Campfire: Rest action (Restores 50% HP).
     */
    public function campfireRest(Request $request): JsonResponse
    {
        $user = $request->user();
        $progress = $user->getOrCreateTowerProgress();

        $healAmount = (int) round($progress->base_max_hp * 0.50);
        $progress->healAmount($healAmount);

        return response()->json([
            'success' => true,
            'message' => "Beristirahat di api unggun memulihkan +{$healAmount} HP!",
            'player_current_hp' => $progress->player_current_hp,
        ]);
    }

    /**
     * Campfire: Study action (+30% ATK Boss Buff).
     */
    public function campfireStudy(Request $request): JsonResponse
    {
        $user = $request->user();
        $progress = $user->getOrCreateTowerProgress();

        $buffs = $progress->active_buffs ?? [];
        $buffs['atk_multiplier'] = 1.30;
        $buffs['campfire_study'] = true;

        $progress->active_buffs = $buffs;
        $progress->save();

        return response()->json([
            'success' => true,
            'message' => 'Meditasi kosakata selesai! Buff +30% ATK aktif untuk pertarungan Boss!',
            'active_buffs' => $progress->active_buffs,
        ]);
    }

    /**
     * Open Mystery Word Chest via Anagram solve.
     */
    public function openChest(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'word_sense_id' => 'required|integer|exists:word_senses,id',
            'solved_word' => 'required|string',
        ]);

        $sense = WordSense::with('word')->findOrFail($validated['word_sense_id']);
        $expected = strtoupper(trim($sense->word->headword));
        $typed = strtoupper(trim($validated['solved_word']));

        if ($typed !== $expected) {
            return response()->json([
                'success' => false,
                'message' => 'Susunan kata salah! Peti tetap terkunci.',
            ], 422);
        }

        $user = $request->user();
        $rewardCoins = rand(25, 60);
        $user->coins += $rewardCoins;
        $user->save();

        return response()->json([
            'success' => true,
            'message' => "Peti terbuka! Kamu mendapatkan +{$rewardCoins} Koin!",
            'reward_coins' => $rewardCoins,
            'total_coins' => $user->coins,
        ]);
    }
}
