<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudyLog extends Model
{
    use HasFactory;

    protected $table = 'study_logs';

    protected $fillable = [
        'user_id',
        'word_sense_id',
        'studied_date',
        'session_type',
    ];

    protected function casts(): array
    {
        return [
            'studied_date' => 'date',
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
}
