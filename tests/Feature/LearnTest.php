<?php

use App\Models\User;
use App\Models\UserWordProgress;
use App\Models\Word;
use App\Models\WordSense;

test('guests are redirected from learn page', function () {
    $response = $this->get('/learn');
    $response->assertRedirect('/login');
});

test('authenticated user can view learn page with unlearned words', function () {
    $user = User::factory()->create();

    // Buat beberapa kata dan senses
    for ($i = 1; $i <= 6; $i++) {
        $word = Word::create([
            'headword' => "word{$i}",
            'clean_word' => "word{$i}",
        ]);

        WordSense::create([
            'word_id' => $word->id,
            'pos' => 'noun',
            'cefr' => 'A1',
            'meaning_id' => "arti {$i}",
            'definition_id' => "definisi {$i}",
            'example_en' => "This is example {$i}.",
            'example_id' => "Ini contoh {$i}.",
        ]);
    }

    $response = $this->actingAs($user)->get('/learn');
    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('Learn/Index')
        ->has('words', 5)
        ->has('dailyGoal')
    );
});

test('learn page filters words correctly by difficulty tier', function () {
    $user = User::factory()->create();

    // Buat kata Beginner (A1) dan Advanced (C1)
    $wordA1 = Word::create(['headword' => 'easy', 'clean_word' => 'easy']);
    WordSense::create([
        'word_id' => $wordA1->id,
        'pos' => 'adjective',
        'cefr' => 'A1',
        'meaning_id' => 'mudah',
        'example_en' => 'This is easy.',
        'example_id' => 'Ini mudah.',
    ]);

    $wordC1 = Word::create(['headword' => 'sophisticated', 'clean_word' => 'sophisticated']);
    WordSense::create([
        'word_id' => $wordC1->id,
        'pos' => 'adjective',
        'cefr' => 'C1',
        'meaning_id' => 'canggih',
        'example_en' => 'This is sophisticated.',
        'example_id' => 'Ini canggih.',
    ]);

    $response = $this->actingAs($user)->get('/learn?tier=advanced');
    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('Learn/Index')
        ->where('selectedTier', 'advanced')
        ->where('words.0.headword', 'sophisticated')
    );
});

test('completing a learn session updates database to Box 1, adds XP, and sets streak', function () {
    $user = User::factory()->create([
        'xp' => 0,
        'level' => 1,
        'streak_count' => 0,
    ]);

    $senses = [];
    for ($i = 1; $i <= 5; $i++) {
        $word = Word::create([
            'headword' => "testword{$i}",
            'clean_word' => "testword{$i}",
        ]);

        $senses[] = WordSense::create([
            'word_id' => $word->id,
            'pos' => 'verb',
            'cefr' => 'A1',
            'meaning_id' => "makna {$i}",
            'definition_id' => "definisi {$i}",
            'example_en' => "Example sentence {$i}.",
            'example_id' => "Contoh kalimat {$i}.",
        ]);
    }

    $senseIds = collect($senses)->pluck('id')->toArray();

    $response = $this->actingAs($user)->postJson('/learn/complete', [
        'sense_ids' => $senseIds,
        'duration_seconds' => 45,
    ]);

    $response->assertOk();
    $response->assertJson([
        'success' => true,
        'xp_earned' => 50,
    ]);

    // Verifikasi 5 kata masuk ke Box 1 di user_word_progress
    foreach ($senseIds as $id) {
        $this->assertDatabaseHas('user_word_progress', [
            'user_id' => $user->id,
            'word_sense_id' => $id,
            'box_level' => 1,
            'interval_days' => 1,
            'status' => 'learning',
        ]);
    }

    // Verifikasi XP & streak bertambah
    $user->refresh();
    expect($user->xp)->toBe(50);
    expect($user->streak_count)->toBe(1);
    expect($user->hasStudiedToday())->toBeTrue();

    // Verifikasi sesi permainan tersimpan
    $this->assertDatabaseHas('game_sessions', [
        'user_id' => $user->id,
        'game_type' => 'learn_new',
        'xp_earned' => 50,
    ]);
});
