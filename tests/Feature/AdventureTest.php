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

test('dungeon page requires authentication', function () {
    $response = $this->get(route('adventure.enter-floor', ['floor' => 1]));

    $response->assertRedirect(route('login'));
});

test('authenticated user can enter dungeon floor 1 with camps and boss data', function () {
    $user = User::factory()->create([
        'level' => 3,
        'xp' => 500,
    ]);

    $word = Word::create([
        'headword' => 'run',
        'clean_word' => 'run',
    ]);

    WordSense::create([
        'word_id' => $word->id,
        'pos' => 'verb',
        'cefr' => 'A1',
        'meaning_id' => 'berlari',
        'definition_id' => 'bergerak cepat dengan kaki',
        'example_en' => 'I run every morning.',
        'example_id' => 'Saya berlari setiap pagi.',
    ]);

    $response = $this->actingAs($user)->get(route('adventure.enter-floor', ['floor' => 1]));

    $response->assertStatus(200);
    $response->assertInertia(fn ($page) => $page
        ->component('Adventure/Dungeon')
        ->where('floor', 1)
        ->where('cefr', 'A1')
        ->has('player')
        ->where('player.level', 3)
        ->has('camps')
        ->has('boss')
        ->where('boss.name', 'Slime King')
        ->has('words')
        ->has('totalCamps')
    );
});

test('dungeon rejects invalid floor numbers', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('adventure.enter-floor', ['floor' => 0]))->assertStatus(404);
    $this->actingAs($user)->get(route('adventure.enter-floor', ['floor' => 101]))->assertStatus(404);
});
