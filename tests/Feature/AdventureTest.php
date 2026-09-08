<?php

use App\Models\User;
use App\Models\Word;
use App\Models\WordSense;

test('adventure page requires authentication', function () {
    $response = $this->get(route('adventure.index'));

    $response->assertRedirect(route('login'));
});

test('authenticated user can load 3d adventure page with player and town data', function () {
    $user = User::factory()->create([
        'level' => 5,
        'xp' => 1200,
    ]);

    $response = $this->actingAs($user)->get(route('adventure.index'));

    $response->assertStatus(200);
    $response->assertInertia(fn ($page) => $page
        ->component('Adventure/Index')
        ->has('player')
        ->where('player.level', 5)
        ->has('tower')
        ->has('town')
        ->where('town.name', 'Lexicon Haven')
    );
});

test('authenticated user can fetch floor 1 dungeon data', function () {
    $user = User::factory()->create();

    $word = Word::create([
        'headword' => 'apple',
        'clean_word' => 'apple',
    ]);

    WordSense::create([
        'word_id' => $word->id,
        'pos' => 'noun',
        'cefr' => 'A1',
        'meaning_id' => 'apel',
        'definition_id' => 'buah apel',
        'example_en' => 'I eat an apple.',
        'example_id' => 'Saya makan sebuah apel.',
    ]);

    $response = $this->actingAs($user)->get(route('adventure.floor-data', ['floor' => 1]));

    $response->assertStatus(200);
    $response->assertJson([
        'success' => true,
        'floor' => 1,
        'recommended_cefr' => 'A1',
    ]);
});
