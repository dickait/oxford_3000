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

    /**
     * Daftar pertanyaan keamanan standar untuk pemulihan kata sandi.
     */
    public const SECURITY_QUESTIONS = [
        'Apa nama hewan peliharaan pertamamu?',
        'Di kota mana kamu dilahirkan?',
        'Apa nama sekolah dasar (SD) pertamamu?',
        'Apa makanan favorit masa kecilmu?',
        'Apa judul film atau buku favorit pertamamu?',
        'Siapa nama sahabat terbaik masa kecilmu?',
        'Apa nama jalan tempat tinggal masa kecilmu?',
    ];

    public const ROLE_SUPER_ADMIN = 'super_admin';
    public const ROLE_ADMIN = 'admin';
    public const ROLE_USER = 'user';

    protected $fillable = [
        'name',
        'email',
        'role',
        'is_active',
        'last_login_at',
        'password',
        'security_question',
        'security_answer',
        'xp',
        'level',
        'streak_count',
        'best_streak',
        'last_study_date',
        'streak_freeze_count',
    ];

    protected $hidden = [
        'password',
        'security_answer',
        'remember_token',
    ];

    protected $attributes = [
        'role' => self::ROLE_USER,
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'last_study_date' => 'date',
            'last_login_at' => 'datetime',
            'is_active' => 'boolean',
            'xp' => 'integer',
            'level' => 'integer',
            'streak_count' => 'integer',
            'best_streak' => 'integer',
            'streak_freeze_count' => 'integer',
        ];
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === self::ROLE_SUPER_ADMIN;
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function canManageUsers(): bool
    {
        return $this->isSuperAdmin() || $this->isAdmin();
    }

    public function isMasterSuperAdmin(): bool
    {
        return $this->email === 'dickaariptian@gmail.com';
    }

    public function hasRole(string|array $roles): bool
    {
        if (is_array($roles)) {
            return in_array($this->role, $roles, true);
        }

        return $this->role === $roles;
    }

    protected $appends = [
        'rank_details',
    ];

    public function progress(): HasMany
    {
        return $this->hasMany(UserWordProgress::class);
    }

    public function studyLogs(): HasMany
    {
        return $this->hasMany(StudyLog::class);
    }

    public function gameSessions(): HasMany
    {
        return $this->hasMany(GameSession::class);
    }

    public function journals(): HasMany
    {
        return $this->hasMany(Journal::class);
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

    /**
     * Daftar seluruh 6 tier pangkat Oxford Progression Roadmap (Level 1-100).
     */
    public static function getAllTiers(): array
    {
        return [
            [
                'tier' => 'bronze',
                'name' => 'Novice Explorer',
                'badge' => '🥉',
                'level_range' => 'Level 1 – 15',
                'min_level' => 1,
                'max_level' => 15,
                'min_xp' => self::getRequiredXpForLevel(1),
                'cefr_focus' => 'A1 Beginner (Dasar)',
                'desc' => 'Membangun fondasi 1.000 kata dasar pertama.',
                'gradient' => 'from-amber-900/40 via-amber-800/20 to-slate-900',
                'border' => 'border-amber-700/50',
                'text_color' => 'text-amber-400',
            ],
            [
                'tier' => 'silver',
                'name' => 'Apprentice Blaster',
                'badge' => '🥈',
                'level_range' => 'Level 16 – 30',
                'min_level' => 16,
                'max_level' => 30,
                'min_xp' => self::getRequiredXpForLevel(16),
                'cefr_focus' => 'A2 Elementary (Menengah Bawah)',
                'desc' => 'Mengembangkan kosakata percakapan dan situasi sehari-hari.',
                'gradient' => 'from-slate-800/60 via-slate-700/20 to-slate-900',
                'border' => 'border-slate-500/50',
                'text_color' => 'text-slate-300',
            ],
            [
                'tier' => 'gold',
                'name' => 'Master Scholar',
                'badge' => '🥇',
                'level_range' => 'Level 31 – 50',
                'min_level' => 31,
                'max_level' => 50,
                'min_xp' => self::getRequiredXpForLevel(31),
                'cefr_focus' => 'B1 Intermediate (Menengah)',
                'desc' => 'Kemampuan memahami opini, narasi, dan konteks profesional.',
                'gradient' => 'from-amber-500/20 via-yellow-500/10 to-slate-900',
                'border' => 'border-amber-500/50',
                'text_color' => 'text-yellow-300',
            ],
            [
                'tier' => 'platinum',
                'name' => 'Grandmaster Polyglot',
                'badge' => '💎',
                'level_range' => 'Level 51 – 75',
                'min_level' => 51,
                'max_level' => 75,
                'min_xp' => self::getRequiredXpForLevel(51),
                'cefr_focus' => 'B2 Upper-Intermediate (Menengah Atas)',
                'desc' => 'Penguasaan kosakata akademik, literatur, dan diskusi teknis.',
                'gradient' => 'from-cyan-500/20 via-blue-500/10 to-slate-900',
                'border' => 'border-cyan-400/50',
                'text_color' => 'text-cyan-300',
            ],
            [
                'tier' => 'amethyst',
                'name' => 'Supreme Linguist',
                'badge' => '🔮',
                'level_range' => 'Level 76 – 99',
                'min_level' => 76,
                'max_level' => 99,
                'min_xp' => self::getRequiredXpForLevel(76),
                'cefr_focus' => 'C1 Advanced (Mahir Oxford)',
                'desc' => 'Pemahaman nuansa bahasa tingkat lanjut dan ekspresi kompleks.',
                'gradient' => 'from-purple-500/20 via-pink-500/10 to-slate-900',
                'border' => 'border-purple-400/50',
                'text_color' => 'text-purple-300',
            ],
            [
                'tier' => 'radiant',
                'name' => 'Oxford Legend',
                'badge' => '👑',
                'level_range' => 'Level 100 (Max)',
                'min_level' => 100,
                'max_level' => 100,
                'min_xp' => self::getRequiredXpForLevel(100),
                'cefr_focus' => 'C2 Mastery & Native (Puncak)',
                'desc' => 'Koleksi seluruh kosakata Oxford 3000 & 5000 telah dikuasai sempurna.',
                'gradient' => 'from-amber-400/20 via-pink-500/15 to-purple-600/20',
                'border' => 'border-amber-400/60',
                'text_color' => 'text-amber-300',
            ],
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
