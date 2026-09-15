<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ToeflQuestion extends Model
{
    use HasFactory;

    protected $fillable = [
        'skill_id',
        'section',
        'type',
        'cluster_id',
        'module_code',
        'sentence',
        'options',
        'correct_answer',
        'trap_type',
        'explanation',
        'is_ai_generated',
        'ai_provider',
        'ai_model',
        'created_by_user_id',
    ];

    protected $casts = [
        'options' => 'array',
        'is_ai_generated' => 'boolean',
        'cluster_id' => 'integer',
    ];

    public function skill(): BelongsTo
    {
        return $this->belongsTo(ToeflSkill::class, 'skill_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(ToeflPracticeAnswer::class, 'question_id');
    }
}
