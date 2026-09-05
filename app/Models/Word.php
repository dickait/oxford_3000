<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Word extends Model
{
    use HasFactory;

    protected $fillable = [
        'headword',
        'clean_word',
        'clarification',
        'raw_text',
        'ipa',
        'pronunciation_id',
    ];

    public function senses(): HasMany
    {
        return $this->hasMany(WordSense::class);
    }
}
