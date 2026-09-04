<?php

use App\Models\Word;
use App\Models\WordSense;
use Illuminate\Support\Facades\Artisan;

test('it imports vocabulary from sample enriched json', function () {
    Artisan::call('vocabulary:import', [
        'file' => 'data/oxford_3000_sample_enriched.json',
    ]);

    expect(Word::count())->toBeGreaterThan(0)
        ->and(WordSense::count())->toBeGreaterThan(0);

    $word = Word::where('clean_word', 'achieve')->first();
    expect($word)->not->toBeNull()
        ->and($word->senses)->toHaveCount(1)
        ->and($word->senses->first()->meaning_id)->toContain('mencapai');
});
