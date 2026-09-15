<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ToeflPracticeAnswer extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'session_id',
        'question_id',
        'user_answer',
        'is_correct',
        'time_taken_seconds',
        'created_at',
    ];

    protected $casts = [
        'is_correct' => 'boolean',
        'time_taken_seconds' => 'integer',
        'created_at' => 'datetime',
    ];

    public function session(): BelongsTo
    {
        return $this->belongsTo(ToeflPracticeSession::class, 'session_id');
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(ToeflQuestion::class, 'question_id');
    }
}
