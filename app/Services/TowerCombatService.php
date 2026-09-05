<?php

namespace App\Services;

use App\Models\DungeonFloor;
use App\Models\TowerItem;
use App\Models\User;
use App\Models\UserTowerInventory;
use App\Models\UserTowerProgress;
use App\Models\WordSense;
use Illuminate\Database\Eloquent\Collection;

class TowerCombatService
{
    /**
     * Base damage mapping per CEFR level according to PRD.
     */
    public const CEFR_BASE_DAMAGE = [
        'A1' => 20,
        'A2' => 40,
        'B1' => 80,
        'B2' => 150,
        'C1' => 280,
        'C2' => 400,
    ];

    /**
     * Calculate player spell attack damage.
     * Formula: (Base + ATK) * Length * Speed * Combo * Mastery * Crit * PowerSurge
     */
    public function calculatePlayerDamage(
        string $cefrLevel,
        int $wordLength,
        int $playerAtk,
        float $timeTakenSec,
        int $comboStreak,
        bool $isMastered = false,
        float $powerSurgeMultiplier = 1.0,
        float $customBuffMultiplier = 1.0
    ): array {
        $baseDamage = self::CEFR_BASE_DAMAGE[strtoupper($cefrLevel)] ?? 20;
        $effectiveBase = $baseDamage + $playerAtk;

        // Length multiplier: +10% per letter above 4 letters (capped at 2.0x)
        $lengthMultiplier = 1.0 + max(0, ($wordLength - 4) * 0.10);
        $lengthMultiplier = min(2.0, $lengthMultiplier);

        // Speed bonus: up to 1.5x if answered in < 3s, linear decay down to 1.0x at 6s
        $speedBonus = 1.0;
        if ($timeTakenSec < 3.0) {
            $speedBonus = 1.5;
        } elseif ($timeTakenSec < 6.0) {
            $speedBonus = 1.0 + ((6.0 - $timeTakenSec) / 3.0) * 0.5;
        }

        // Combo multiplier: +5% per streak (max 2.0x)
        $comboMultiplier = min(2.0, 1.0 + ($comboStreak * 0.05));

        // Word Mastery bonus (+20% if mastered)
        $masteryBonus = $isMastered ? 1.20 : 1.0;

        // Critical Strike: Answered in < 3.0 seconds
        $isCritical = $timeTakenSec < 3.0;
        $critMultiplier = $isCritical ? 2.0 : 1.0;

        $totalDamage = (int) round(
            $effectiveBase
            * $lengthMultiplier
            * $speedBonus
            * $comboMultiplier
            * $masteryBonus
            * $critMultiplier
            * $powerSurgeMultiplier
            * $customBuffMultiplier
        );

        return [
            'total_damage' => max(1, $totalDamage),
            'is_critical' => $isCritical,
            'speed_bonus' => round($speedBonus, 2),
            'combo_multiplier' => round($comboMultiplier, 2),
            'length_multiplier' => round($lengthMultiplier, 2),
            'base_damage' => $baseDamage,
        ];
    }

    /**
     * Calculate enemy damage taken by the player (mitigated by Player DEF).
     */
    public function calculateEnemyDamage(int $monsterAtk, int $playerDef, bool $isGuarded = false): int
    {
        $rawDamage = max(1, $monsterAtk - $playerDef);
        if ($isGuarded) {
            $rawDamage = (int) ceil($rawDamage * 0.5); // Guard cuts 50%
        }
        return max(1, $rawDamage);
    }

    /**
     * Generate word pool for the encounter based on floor level and CEFR.
     */
    public function generateWordPoolForFloor(int $floorNumber, string $recommendedCefr, int $count = 15): array
    {
        $levels = match (strtoupper($recommendedCefr)) {
            'A1' => ['A1', 'A2'],
            'A2' => ['A1', 'A2', 'B1'],
            'B1' => ['A2', 'B1', 'B2'],
            'B2' => ['B1', 'B2', 'C1'],
            'C1' => ['B2', 'C1'],
            default => ['A1', 'A2'],
        };

        // If floor >= 50, allow 10% chance of C1 danger words
        if ($floorNumber >= 50 && !in_array('C1', $levels, true)) {
            $levels[] = 'C1';
        }

        $senses = WordSense::with('word')
            ->whereIn('cefr', $levels)
            ->whereNotNull('meaning_id')
            ->inRandomOrder()
            ->limit($count)
            ->get();

        // Fallback if empty
        if ($senses->isEmpty()) {
            $senses = WordSense::with('word')
                ->whereNotNull('meaning_id')
                ->inRandomOrder()
                ->limit($count)
                ->get();
        }

        return $senses->map(function ($sense) {
            $word = $sense->word->headword;
            return [
                'sense_id' => $sense->id,
                'word_id' => $sense->word_id,
                'headword' => strtoupper($word),
                'part_of_speech' => $sense->pos,
                'cefr_level' => $sense->cefr ?? 'A1',
                'meaning' => $sense->meaning_id,
                'example' => $sense->example_en,
                'example_translation' => $sense->example_id,
                'word_length' => strlen($word),
            ];
        })->toArray();
    }

    /**
     * Apply consumable item effect.
     */
    public function applyItemEffect(User $user, UserTowerProgress $progress, TowerItem $item): array
    {
        $inventory = UserTowerInventory::where('user_id', $user->id)
            ->where('item_id', $item->id)
            ->first();

        if (!$inventory || $inventory->quantity < 1) {
            return [
                'success' => false,
                'message' => 'Item tidak tersedia di inventory.',
            ];
        }

        // Deduct quantity
        $inventory->quantity -= 1;
        if ($inventory->quantity === 0) {
            $inventory->quick_slot = null;
        }
        $inventory->save();

        $result = [
            'success' => true,
            'item_code' => $item->code,
            'effect_type' => $item->effect_type,
            'effect_value' => $item->effect_value,
            'remaining_quantity' => $inventory->quantity,
        ];

        switch ($item->effect_type) {
            case 'heal':
                $progress->healAmount($item->effect_value);
                $result['player_current_hp'] = $progress->player_current_hp;
                $result['message'] = "HP pulih sebesar +{$item->effect_value}!";
                break;

            case 'freeze':
                $result['freeze_duration_sec'] = $item->effect_value;
                $result['message'] = "Waktu membeku selama {$item->effect_value} detik!";
                break;

            case 'reveal':
                $result['letters_to_reveal'] = $item->effect_value;
                $result['message'] = "Membuka {$item->effect_value} huruf petunjuk!";
                break;

            case 'buff_atk':
                $result['power_surge_multiplier'] = 2.0;
                $result['message'] = "Serangan berikutnya menghasilkan 2x Damage!";
                break;

            default:
                $result['message'] = 'Item berhasil digunakan!';
        }

        return $result;
    }
}
