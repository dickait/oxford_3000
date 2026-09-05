<?php

use App\Models\GameSession;
use App\Models\User;
use App\Models\Word;
use App\Models\WordSense;

test('spell blaster game page requires authentication', function () {
    $response = $this->get(route('games.spell-blaster'));

    $response->assertRedirect(route('login'));
});

test('authenticated user can load spell blaster game page with words', function () {
    $user = User::factory()->create();

    $word = Word::create([
        'headword' => 'absorb',
        'clean_word' => 'absorb',
        'ipa' => '/əbˈzɔːrb/',
    ]);

    WordSense::create([
        'word_id' => $word->id,
        'pos' => 'verb',
        'cefr' => 'B2',
        'meaning_id' => 'menyerap',
        'definition_id' => 'mengambil atau menyerap zat',
        'example_en' => 'Plants absorb water.',
        'example_id' => 'Tumbuhan menyerap air.',
    ]);

    $response = $this->actingAs($user)->get(route('games.spell-blaster'));

    $response->assertStatus(200);
    $response->assertInertia(fn ($page) => $page
        ->component('Games/SpellBlaster')
        ->has('words')
        ->has('personalBest')
        ->has('selectedTier')
    );
});

test('user can complete a spell blaster session and receive xp rewards', function () {
    $user = User::factory()->create([
        'xp' => 50,
        'level' => 1,
        'streak_count' => 0,
    ]);

    $payload = [
        'score' => 4500,
        'correct_count' => 8,
        'total_questions' => 10,
        'accuracy' => 90.00,
        'max_combo' => 12,
        'duration_seconds' => 60,
    ];

    $response = $this->actingAs($user)->postJson(route('games.spell-blaster.complete'), $payload);

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
            'is_new_high_score' => true,
        ]);

    $this->assertDatabaseHas('game_sessions', [
        'user_id' => $user->id,
        'game_type' => 'spell_blaster',
        'score' => 4500,
        'correct_count' => 8,
        'max_combo' => 12,
    ]);

    $user->refresh();
    expect($user->xp)->toBeGreaterThan(50)
        ->and($user->streak_count)->toBe(1)
        ->and($user->last_study_date)->not->toBeNull();
});

test('authenticated user can prefetch next batch of words for spell blaster', function () {
    $user = User::factory()->create();

    $word1 = Word::create(['headword' => 'abandon', 'clean_word' => 'abandon']);
    WordSense::create([
        'word_id' => $word1->id,
        'pos' => 'verb',
        'cefr' => 'B2',
        'meaning_id' => 'meninggalkan',
        'definition_id' => 'meninggalkan seseorang atau sesuatu',
        'example_en' => 'They abandoned the ship.',
        'example_id' => 'Mereka meninggalkan kapal.',
    ]);

    $response = $this->actingAs($user)->getJson(route('games.spell-blaster.words', ['tier' => 'all']));

    $response->assertStatus(200)
        ->assertJsonStructure([
            'words' => [
                '*' => ['id', 'word', 'headword', 'ipa', 'pos', 'cefr', 'meaning', 'definition'],
            ],
        ]);
});

test('spell blaster calculates organic xp based on completed words cefr levels and bonuses', function () {
    $user = User::factory()->create([
        'xp' => 0,
        'level' => 1,
    ]);

    $payload = [
        'score' => 6200,
        'correct_count' => 3,
        'total_questions' => 3,
        'accuracy' => 100.0,
        'max_combo' => 15,
        'duration_seconds' => 40,
        'completed_words' => [
            ['word' => 'APPLE', 'cefr' => 'A1'], // 6 XP
            ['word' => 'CULTURE', 'cefr' => 'B1'], // 10 XP
            ['word' => 'RIGOROUS', 'cefr' => 'C1'], // 16 XP
        ],
    ];

    // Expected Base XP: 6 + 10 + 16 = 32 XP
    // Accuracy >= 90: +15 XP
    // Max Combo >= 10: +15 XP
    // Total Expected XP: 62 XP

    $response = $this->actingAs($user)->postJson(route('games.spell-blaster.complete'), $payload);

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
            'xp_earned' => 62,
            'new_xp' => 62,
        ]);

    $user->refresh();
    expect($user->xp)->toBe(62);
});
