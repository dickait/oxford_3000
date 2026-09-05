<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserTowerProgress extends Model
{
    use HasFactory;

    protected $table = 'user_tower_progress';

    protected $fillable = [
        'user_id',
        'current_floor',
        'max_unlocked_floor',
        'player_current_hp',
        'base_max_hp',
        'stat_atk_bonus',
        'stat_def_bonus',
        'active_buffs',
        'failed_words_cache',
        'cleared_camps',
        'has_boss_key',
    ];

    protected function casts(): array
    {
        return [
            'current_floor' => 'integer',
            'max_unlocked_floor' => 'integer',
            'player_current_hp' => 'integer',
            'base_max_hp' => 'integer',
            'stat_atk_bonus' => 'integer',
            'stat_def_bonus' => 'integer',
            'active_buffs' => 'array',
            'failed_words_cache' => 'array',
            'cleared_camps' => 'array',
            'has_boss_key' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getMaxHpAttribute(): int
    {
        return $this->base_max_hp;
    }

    public function healFull(): self
    {
        $this->player_current_hp = $this->max_hp;
        $this->save();
        return $this;
    }

    public function healAmount(int $amount): self
    {
        $this->player_current_hp = min($this->max_hp, $this->player_current_hp + $amount);
        $this->save();
        return $this;
    }

    public function applyDamage(int $rawDamage): int
    {
        $mitigatedDamage = max(1, $rawDamage - $this->stat_def_bonus);
        $this->player_current_hp = max(0, $this->player_current_hp - $mitigatedDamage);
        $this->save();
        return $mitigatedDamage;
    }

    public function isAlive(): bool
    {
        return $this->player_current_hp > 0;
    }

    public function resetFloorState(): self
    {
        $this->cleared_camps = [];
        $this->has_boss_key = false;
        $this->save();
        return $this;
    }

    public function clearCamp(string $campId): self
    {
        $cleared = $this->cleared_camps ?? [];
        if (!in_array($campId, $cleared, true)) {
            $cleared[] = $campId;
            $this->cleared_camps = $cleared;
        }
        $this->save();
        return $this;
    }

    public function isAllCampsCleared(int $totalCamps): bool
    {
        $cleared = $this->cleared_camps ?? [];
        return count($cleared) >= $totalCamps;
    }

    public function recordFailedWord(int $wordId): self
    {
        $failed = $this->failed_words_cache ?? [];
        if (!in_array($wordId, $failed, true)) {
            $failed[] = $wordId;
            $this->failed_words_cache = $failed;
        }
        $this->save();
        return $this;
    }

    public function clearFailedWords(): self
    {
        $this->failed_words_cache = [];
        $this->save();
        return $this;
    }
}
