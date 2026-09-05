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

    /**
     * Dapatkan bobot EXP per kata berdasarkan level CEFR.
     */
    public static function getCefrXpWeight(?string $cefr, string $context = 'learn'): int
    {
        $cefrUpper = strtoupper(trim((string) $cefr));

        if ($context === 'game') {
            return match ($cefrUpper) {
                'A1' => 6,
                'A2' => 8,
                'B1' => 10,
                'B2' => 13,
                'C1' => 16,
                default => 8,
            };
        }

        // Default context: 'learn'
        return match ($cefrUpper) {
            'A1' => 8,
            'A2' => 10,
            'B1' => 13,
            'B2' => 16,
            'C1' => 20,
            default => 10,
        };
    }

    /**
     * Dapatkan pengali skor kata di game Spell Blaster berdasarkan CEFR.
     */
    public static function getCefrScoreMultiplier(?string $cefr): float
    {
        $cefrUpper = strtoupper(trim((string) $cefr));

        return match ($cefrUpper) {
            'A1' => 1.0,
            'A2' => 1.2,
            'B1' => 1.5,
            'B2' => 1.8,
            'C1' => 2.2,
            default => 1.0,
        };
    }
}
