<?php

namespace App\Http\Controllers;

use App\Models\DungeonFloor;
use App\Models\TowerItem;
use App\Models\UserTowerInventory;
use App\Models\UserTowerProgress;
use App\Models\WordSense;
use App\Services\TowerCombatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TowerCombatController extends Controller
{
    public function __construct(
        protected TowerCombatService $combatService
    ) {}

    /**
     * Start a seamless in-map battle encounter (JSON API).
     */
    public function startEncounter(Request $request): JsonResponse
    {
        $user = $request->user();
        $progress = $user->getOrCreateTowerProgress();

        $floorNumber = (int) $request->input('floor', max(1, $progress->current_floor));
        $floor = DungeonFloor::where('floor_number', $floorNumber)->first()
            ?? DungeonFloor::where('floor_number', 1)->firstOrFail();

        $campId = $request->input('camp_id'); // null if boss battle
        $isBoss = empty($campId) && $floor->isBossFloor();

        if ($isBoss) {
            $monster = [
                'id' => 'boss_' . $floor->floor_number,
                'name' => $floor->boss_name,
                'type' => 'boss',
                'sprite' => $floor->boss_sprite ?? 'boss_slime_king',
                'max_hp' => $floor->boss_hp ?? 500,
                'current_hp' => $floor->boss_hp ?? 500,
                'atk' => $floor->boss_atk ?? 25,
                'attack_interval_sec' => $floor->boss_attack_interval_sec ?? 5,
                'is_boss' => true,
            ];
        } else {
            $camps = $floor->camps_config ?? [];
            $campData = collect($camps)->firstWhere('id', $campId) ?? ($camps[0] ?? [
                'id' => 'camp_1',
                'name' => 'Monster Outpost',
                'monster_type' => 'slime_green',
                'hp' => 100,
                'atk' => 10,
                'drop_item' => 'potion_hp_small',
            ]);

            $monster = [
                'id' => $campData['id'],
                'name' => $campData['name'],
                'type' => $campData['monster_type'] ?? 'slime_green',
                'sprite' => $campData['monster_type'] ?? 'slime_green',
                'max_hp' => $campData['hp'] ?? 100,
                'current_hp' => $campData['hp'] ?? 100,
                'atk' => $campData['atk'] ?? 10,
                'attack_interval_sec' => 8,
                'is_boss' => false,
                'drop_item' => $campData['drop_item'] ?? null,
            ];
        }

        $quickItems = UserTowerInventory::with('item')
            ->where('user_id', $user->id)
            ->whereNotNull('quick_slot')
            ->where('quantity', '>', 0)
            ->orderBy('quick_slot')
            ->get()
            ->map(fn ($inv) => [
                'inventory_id' => $inv->id,
                'item_id' => $inv->item_id,
                'code' => $inv->item->code,
                'name' => $inv->item->name,
                'type' => $inv->item->type,
                'effect_type' => $inv->item->effect_type,
                'effect_value' => $inv->item->effect_value,
                'icon_asset' => $inv->item->icon_asset,
                'quantity' => $inv->quantity,
                'quick_slot' => $inv->quick_slot,
            ]);

        $wordPool = $this->combatService->generateWordPoolForFloor(
            $floor->floor_number,
            $floor->recommended_cefr,
            20
        );

        return response()->json([
            'success' => true,
            'monster' => $monster,
            'quick_items' => $quickItems,
            'word_pool' => $wordPool,
            'player' => [
                'current_hp' => $progress->player_current_hp,
                'max_hp' => $progress->base_max_hp,
                'atk' => $progress->stat_atk_bonus,
                'def' => $progress->stat_def_bonus,
                'coins' => $user->coins,
                'active_buffs' => $progress->active_buffs ?? [],
            ],
        ]);
    }

    /**
     * Render the Tower Battle Arena Inertia page.
     */
    public function arena(Request $request): Response
    {
        $user = $request->user();
        $progress = $user->getOrCreateTowerProgress();

        $floorNumber = (int) $request->query('floor', max(1, $progress->current_floor));
        $floor = DungeonFloor::where('floor_number', $floorNumber)->first()
            ?? DungeonFloor::where('floor_number', 1)->firstOrFail();

        $campId = $request->query('camp_id'); // null if boss battle
        $isBoss = empty($campId) && $floor->isBossFloor();

        // Determine Monster Stats
        if ($isBoss) {
            $monster = [
                'id' => 'boss_' . $floor->floor_number,
                'name' => $floor->boss_name,
                'type' => 'boss',
                'sprite' => $floor->boss_sprite ?? 'boss_slime_king',
                'max_hp' => $floor->boss_hp ?? 500,
                'current_hp' => $floor->boss_hp ?? 500,
                'atk' => $floor->boss_atk ?? 25,
                'attack_interval_sec' => $floor->boss_attack_interval_sec ?? 5,
                'is_boss' => true,
            ];
        } else {
            // Find specific camp from camps_config
            $camps = $floor->camps_config ?? [];
            $campData = collect($camps)->firstWhere('id', $campId) ?? ($camps[0] ?? [
                'id' => 'camp_1',
                'name' => 'Monster Outpost',
                'monster_type' => 'slime_green',
                'hp' => 100,
                'atk' => 10,
                'drop_item' => 'potion_hp_small',
            ]);

            $monster = [
                'id' => $campData['id'],
                'name' => $campData['name'],
                'type' => $campData['monster_type'] ?? 'slime_green',
                'sprite' => $campData['monster_type'] ?? 'slime_green',
                'max_hp' => $campData['hp'] ?? 100,
                'current_hp' => $campData['hp'] ?? 100,
                'atk' => $campData['atk'] ?? 10,
                'attack_interval_sec' => 8,
                'is_boss' => false,
                'drop_item' => $campData['drop_item'] ?? null,
            ];
        }

        // Fetch Quick Slot Items
        $quickItems = UserTowerInventory::with('item')
            ->where('user_id', $user->id)
            ->whereNotNull('quick_slot')
            ->where('quantity', '>', 0)
            ->orderBy('quick_slot')
            ->get()
            ->map(fn ($inv) => [
                'inventory_id' => $inv->id,
                'item_id' => $inv->item_id,
                'code' => $inv->item->code,
                'name' => $inv->item->name,
                'type' => $inv->item->type,
                'effect_type' => $inv->item->effect_type,
                'effect_value' => $inv->item->effect_value,
                'icon_asset' => $inv->item->icon_asset,
                'quantity' => $inv->quantity,
                'quick_slot' => $inv->quick_slot,
            ]);

        // Generate initial word pool
        $wordPool = $this->combatService->generateWordPoolForFloor(
            $floor->floor_number,
            $floor->recommended_cefr,
            20
        );

        return Inertia::render('Tower/BattleArena', [
            'floor' => $floor,
            'monster' => $monster,
            'player' => [
                'current_hp' => $progress->player_current_hp,
                'max_hp' => $progress->base_max_hp,
                'atk' => $progress->stat_atk_bonus,
                'def' => $progress->stat_def_bonus,
                'coins' => $user->coins,
                'active_buffs' => $progress->active_buffs ?? [],
            ],
            'quick_items' => $quickItems,
            'word_pool' => $wordPool,
        ]);
    }

    /**
     * Submit a typed spell word to attack the monster.
     */
    public function submitSpell(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'word_sense_id' => 'required|integer',
            'typed_word' => 'required|string',
            'time_taken_sec' => 'required|numeric|min:0',
            'combo_streak' => 'required|integer|min:0',
            'monster_current_hp' => 'required|integer|min:0',
            'power_surge_active' => 'boolean',
        ]);

        $sense = WordSense::with('word')->findOrFail($validated['word_sense_id']);
        $expectedWord = strtoupper(trim($sense->word->headword));
        $typedWord = strtoupper(trim($validated['typed_word']));

        $user = $request->user();
        $progress = $user->getOrCreateTowerProgress();

        if ($typedWord !== $expectedWord) {
            // Failed spelling: record to failed words cache for Defeat Recap
            $progress->recordFailedWord($sense->word_id);

            return response()->json([
                'success' => false,
                'message' => 'Ejaan salah!',
                'expected_word' => $expectedWord,
                'reset_combo' => true,
            ]);
        }

        // Word is correct! Calculate damage
        $powerSurgeMultiplier = !empty($validated['power_surge_active']) ? 2.0 : 1.0;
        $activeBuffs = $progress->active_buffs ?? [];
        $customBuffMultiplier = (float) ($activeBuffs['atk_multiplier'] ?? 1.0);

        // Check if word is mastered
        $userWordProgress = $user->progress()->where('word_id', $sense->word_id)->first();
        $isMastered = $userWordProgress ? $userWordProgress->is_mastered : false;

        $damageResult = $this->combatService->calculatePlayerDamage(
            cefrLevel: $sense->cefr ?? 'A1',
            wordLength: strlen($expectedWord),
            playerAtk: $progress->stat_atk_bonus,
            timeTakenSec: (float) $validated['time_taken_sec'],
            comboStreak: (int) $validated['combo_streak'],
            isMastered: $isMastered,
            powerSurgeMultiplier: $powerSurgeMultiplier,
            customBuffMultiplier: $customBuffMultiplier
        );

        $newMonsterHp = max(0, $validated['monster_current_hp'] - $damageResult['total_damage']);

        return response()->json([
            'success' => true,
            'damage' => $damageResult['total_damage'],
            'is_critical' => $damageResult['is_critical'],
            'damage_breakdown' => $damageResult,
            'monster_new_hp' => $newMonsterHp,
            'is_defeated' => $newMonsterHp === 0,
            'new_combo' => $validated['combo_streak'] + 1,
        ]);
    }

    /**
     * Enemy attacks player when ATB bar reaches max or timeout.
     */
    public function enemyAttack(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'monster_atk' => 'required|integer|min:1',
            'word_sense_id' => 'nullable|integer',
        ]);

        $user = $request->user();
        $progress = $user->getOrCreateTowerProgress();

        if (!empty($validated['word_sense_id'])) {
            $sense = WordSense::find($validated['word_sense_id']);
            if ($sense) {
                $progress->recordFailedWord($sense->word_id);
            }
        }

        $damageTaken = $progress->applyDamage($validated['monster_atk']);

        return response()->json([
            'damage_taken' => $damageTaken,
            'player_current_hp' => $progress->player_current_hp,
            'is_player_dead' => !$progress->isAlive(),
        ]);
    }

    /**
     * Guard action: Takes 50% damage, resets word.
     */
    public function guard(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'monster_atk' => 'required|integer|min:1',
        ]);

        $user = $request->user();
        $progress = $user->getOrCreateTowerProgress();

        $damage = $this->combatService->calculateEnemyDamage(
            monsterAtk: $validated['monster_atk'],
            playerDef: $progress->stat_def_bonus,
            isGuarded: true
        );

        $progress->player_current_hp = max(0, $progress->player_current_hp - $damage);
        $progress->save();

        return response()->json([
            'guarded_damage' => $damage,
            'player_current_hp' => $progress->player_current_hp,
            'is_player_dead' => !$progress->isAlive(),
            'message' => 'Posisi bertahan menahan 50% damage musuh!',
        ]);
    }

    /**
     * Consume a quick slot item.
     */
    public function useItem(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'item_id' => 'required|integer|exists:tower_items,id',
        ]);

        $user = $request->user();
        $progress = $user->getOrCreateTowerProgress();
        $item = TowerItem::findOrFail($validated['item_id']);

        $result = $this->combatService->applyItemEffect($user, $progress, $item);

        return response()->json($result);
    }

    /**
     * Tactical Retreat from battle with 10% floor coin penalty.
     */
    public function retreat(Request $request): JsonResponse
    {
        $user = $request->user();
        $penaltyCoins = (int) floor($user->coins * 0.10);
        $user->coins = max(0, $user->coins - $penaltyCoins);
        $user->save();

        return response()->json([
            'success' => true,
            'penalty_coins' => $penaltyCoins,
            'remaining_coins' => $user->coins,
            'message' => "Mundur taktis berhasil! Kehilangan {$penaltyCoins} koin.",
        ]);
    }

    /**
     * Claim victory rewards after defeating a camp monster or boss.
     */
    public function claimVictory(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'floor_number' => 'required|integer',
            'camp_id' => 'nullable|string',
            'is_boss' => 'required|boolean',
        ]);

        $user = $request->user();
        $progress = $user->getOrCreateTowerProgress();
        $floor = DungeonFloor::where('floor_number', $validated['floor_number'])->firstOrFail();

        $rewards = [
            'xp' => 0,
            'coins' => 0,
            'item_drop' => null,
            'boss_key_acquired' => false,
            'floor_cleared' => false,
        ];

        if ($validated['is_boss']) {
            // Boss Defeated!
            $rewards['xp'] = $floor->reward_xp;
            $rewards['coins'] = $floor->reward_coins;
            $rewards['floor_cleared'] = true;

            // Unlock next floor
            $nextFloor = $floor->floor_number + 1;
            if ($nextFloor > $progress->max_unlocked_floor) {
                $progress->max_unlocked_floor = $nextFloor;
            }
            $progress->current_floor = $nextFloor;
            $progress->resetFloorState();
        } else {
            // Camp Defeated
            $rewards['xp'] = (int) round($floor->reward_xp / max(1, $floor->total_camps));
            $rewards['coins'] = (int) round($floor->reward_coins / max(1, $floor->total_camps));

            if (!empty($validated['camp_id'])) {
                $progress->clearCamp($validated['camp_id']);

                // If camp drops boss key
                $camps = $floor->camps_config ?? [];
                $campData = collect($camps)->firstWhere('id', $validated['camp_id']);
                if (!empty($campData['drop_item'])) {
                    if ($campData['drop_item'] === 'boss_key') {
                        $progress->has_boss_key = true;
                        $rewards['boss_key_acquired'] = true;
                    } else {
                        $item = TowerItem::where('code', $campData['drop_item'])->first();
                        if ($item) {
                            $inv = UserTowerInventory::firstOrCreate(
                                ['user_id' => $user->id, 'item_id' => $item->id],
                                ['quantity' => 0]
                            );
                            $inv->quantity += 1;
                            $inv->save();
                            $rewards['item_drop'] = $item->name;
                        }
                    }
                }
            }
        }

        // Apply XP and Coins to user
        $user->xp += $rewards['xp'];
        $user->coins += $rewards['coins'];
        $user->save();
        $progress->save();

        return response()->json([
            'success' => true,
            'rewards' => $rewards,
            'player' => [
                'xp' => $user->xp,
                'coins' => $user->coins,
                'current_floor' => $progress->current_floor,
                'max_unlocked_floor' => $progress->max_unlocked_floor,
                'has_boss_key' => $progress->has_boss_key,
                'cleared_camps' => $progress->cleared_camps ?? [],
            ],
        ]);
    }
}
