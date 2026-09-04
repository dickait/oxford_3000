<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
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
            'streak_count' => 'integer',
            'best_streak' => 'integer',
            'streak_freeze_count' => 'integer',
        ];
    }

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

    public function hasStudiedToday(): bool
    {
        return $this->last_study_date && $this->last_study_date->isToday();
    }

    public function addXp(int $amount): int
    {
        $this->xp = max(0, ($this->xp ?? 0) + $amount);

        // Recalculate level based on formula 100 * (level ^ 1.5), capped at 50
        $level = 1;
        for ($lvl = 50; $lvl >= 1; $lvl--) {
            $required = (int) (100 * pow($lvl, 1.5));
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
