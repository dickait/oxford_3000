<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'xp',
        'level',
        'coins',
        'streak_count',
        'best_streak',
        'last_study_date',
        'streak_freeze_count',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'last_study_date' => 'date',
            'xp' => 'integer',
            'level' => 'integer',
            'coins' => 'integer',
            'streak_count' => 'integer',
            'best_streak' => 'integer',
            'streak_freeze_count' => 'integer',
        ];
    }

    protected $appends = [
        'rank_details',
    ];

    public function progress(): HasMany
    {
        return $this->hasMany(UserWordProgress::class);
    }

    public function gameSessions(): HasMany
    {
        return $this->hasMany(GameSession::class);
    }

    public function achievements(): BelongsToMany
    {
        return $this->belongsToMany(Achievement::class, 'user_achievements')
            ->withPivot('unlocked_at');
    }

    public function towerProgress(): HasOne
    {
        return $this->hasOne(UserTowerProgress::class);
    }

    public function towerInventory(): HasMany
    {
        return $this->hasMany(UserTowerInventory::class);
    }

    public function getOrCreateTowerProgress(): UserTowerProgress
    {
        return $this->towerProgress()->firstOrCreate([
            'user_id' => $this->id,
        ], [
            'current_floor' => 0,
            'max_unlocked_floor' => 0,
            'player_current_hp' => 100,
            'base_max_hp' => 100,
            'stat_atk_bonus' => 0,
            'stat_def_bonus' => 0,
        ]);
    }

    public function hasStudiedToday(): bool
    {
        return $this->last_study_date && $this->last_study_date->isToday();
    }

    /**
     * Hitung total akumulasi XP minimum yang dibutuhkan untuk mencapai level tertentu.
     * Formula: 50 * (level - 1)^2 + 15 * (level - 1)^2.2
     */
    public static function getRequiredXpForLevel(int $level): int
    {
        if ($level <= 1) {
            return 0;
        }

        $base = $level - 1;
        return (int) round((50 * pow($base, 2)) + (15 * pow($base, 2.2)));
    }

    /**
     * Dapatkan detail titel rank dan tema lencana berdasarkan level (1-100).
     */
    public function getRankDetailsAttribute(): array
    {
        $level = $this->level ?? 1;

        if ($level >= 100) {
            return [
                'title' => 'Oxford Legend',
                'tier' => 'radiant',
                'badge' => '👑',
                'color' => 'from-amber-400 via-pink-400 to-purple-500',
                'border' => 'border-amber-400',
            ];
        }

        if ($level >= 76) {
            return [
                'title' => 'Supreme Linguist',
                'tier' => 'amethyst',
                'badge' => '🔮',
                'color' => 'from-purple-500 to-pink-500',
                'border' => 'border-purple-400',
            ];
        }

        if ($level >= 51) {
            return [
                'title' => 'Grandmaster Polyglot',
                'tier' => 'platinum',
                'badge' => '💎',
                'color' => 'from-cyan-400 to-blue-500',
                'border' => 'border-cyan-400',
            ];
        }

        if ($level >= 31) {
            return [
                'title' => 'Master Scholar',
                'tier' => 'gold',
                'badge' => '🥇',
                'color' => 'from-amber-400 to-yellow-500',
                'border' => 'border-amber-400',
            ];
        }

        if ($level >= 16) {
            return [
                'title' => 'Apprentice Blaster',
                'tier' => 'silver',
                'badge' => '🥈',
                'color' => 'from-slate-300 to-slate-400',
                'border' => 'border-slate-400',
            ];
        }

        return [
            'title' => 'Novice Explorer',
            'tier' => 'bronze',
            'badge' => '🥉',
            'color' => 'from-amber-700 to-amber-800',
            'border' => 'border-amber-700',
        ];
    }

    public function addXp(int $amount): int
    {
        $this->xp = max(0, ($this->xp ?? 0) + $amount);

        // Recalculate level based on formula, capped at level 100
        $level = 1;
        for ($lvl = 100; $lvl >= 1; $lvl--) {
            $required = static::getRequiredXpForLevel($lvl);
            if ($this->xp >= $required) {
                $level = $lvl;
                break;
            }
        }
        $this->level = $level;
        $this->save();

        return $this->xp;
    }

    public function recordStudySession(): void
    {
        $today = now()->startOfDay();
        $lastStudy = $this->last_study_date ? $this->last_study_date->startOfDay() : null;

        if ($lastStudy && $lastStudy->equalTo($today)) {
            // Sudah belajar hari ini, streak tetap aktif
            return;
        }

        if ($lastStudy && $lastStudy->equalTo($today->copy()->subDay())) {
            // Belajar berturut-turut dari kemarin
            $this->streak_count = ($this->streak_count ?? 0) + 1;
        } elseif ($lastStudy && $lastStudy->diffInDays($today) === 2 && ($this->streak_freeze_count ?? 0) > 0) {
            // Terlewat 1 hari tapi terselamatkan Streak Freeze
            $this->streak_freeze_count -= 1;
            $this->streak_count = ($this->streak_count ?? 0) + 1;
        } else {
            // Hari pertama atau streak terputus
            $this->streak_count = 1;
        }

        $this->best_streak = max($this->best_streak ?? 0, $this->streak_count);
        $this->last_study_date = $today;
        $this->save();
    }
}
