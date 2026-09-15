<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ToeflPracticeSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'section',
        'session_type',
        'skill_id',
        'total_questions',
        'correct_count',
        'accuracy_percentage',
        'toefl_scaled_score',
        'time_spent_seconds',
        'ai_model_used',
        'completed_at',
    ];

    protected $casts = [
        'total_questions' => 'integer',
        'correct_count' => 'integer',
        'accuracy_percentage' => 'float',
        'toefl_scaled_score' => 'integer',
        'time_spent_seconds' => 'integer',
        'completed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function skill(): BelongsTo
    {
        return $this->belongsTo(ToeflSkill::class, 'skill_id');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(ToeflPracticeAnswer::class, 'session_id');
    }

    /**
     * Calculate scaled score based on standard ETS TOEFL ITP Section 2 conversion curve.
     */
    public static function calculateScaledScore(int $correct, int $total): int
    {
        if ($total <= 0) {
            return 31;
        }

        $scaledRaw = round(($correct / $total) * 40);

        return match (true) {
            $scaledRaw >= 39 => 68,
            $scaledRaw >= 37 => 65,
            $scaledRaw >= 34 => 60,
            $scaledRaw >= 30 => 55,
            $scaledRaw >= 25 => 50,
            $scaledRaw >= 20 => 45,
            $scaledRaw >= 15 => 40,
            $scaledRaw >= 10 => 35,
            default => 31,
        };
    }
}
