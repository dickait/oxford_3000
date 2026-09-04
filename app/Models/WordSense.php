<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WordSense extends Model
{
    use HasFactory;

    protected $fillable = [
        'word_id',
        'pos',
        'cefr',
        'meaning_id',
        'definition_id',
        'example_en',
        'example_id',
    ];

    public function word(): BelongsTo
    {
        return $this->belongsTo(Word::class);
    }

    public function progress(): HasMany
    {
        return $this->hasMany(UserWordProgress::class);
    }
}
