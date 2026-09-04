<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserWordProgress extends Model
{
    use HasFactory;

    protected $table = 'user_word_progress';

    protected $fillable = [
        'user_id',
        'word_sense_id',
        'box_level',
        'interval_days',
        'next_review_at',
        'last_reviewed_at',
        'review_count',
        'mistake_count',
        'correct_streak',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'box_level' => 'integer',
            'interval_days' => 'integer',
            'next_review_at' => 'datetime',
            'last_reviewed_at' => 'datetime',
            'review_count' => 'integer',
            'mistake_count' => 'integer',
            'correct_streak' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sense(): BelongsTo
    {
        return $this->belongsTo(WordSense::class, 'word_sense_id');
    }

    public function scopeDueForReview(Builder $query): Builder
    {
        return $query->where('next_review_at', '<=', now());
    }

    public function scopeWeak(Builder $query): Builder
    {
        return $query->where('status', 'weak');
    }

    public function scopeMastered(Builder $query): Builder
    {
        return $query->where('status', 'mastered');
    }

    public function scopeLearning(Builder $query): Builder
    {
        return $query->where('status', 'learning');
    }
}
