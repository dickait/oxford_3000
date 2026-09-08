<?php

use App\Models\User;

test('pokedex screen can be rendered for authenticated users', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('pokedex'));

    $response->assertStatus(200);
    $response->assertInertia(fn ($page) => $page
        ->component('Pokedex/Index')
        ->has('words')
        ->has('filters')
        ->has('summary')
    );
});

test('pokedex can filter words by cefr level', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('pokedex', ['cefr' => 'A1']));

    $response->assertStatus(200);
    $response->assertInertia(fn ($page) => $page
        ->component('Pokedex/Index')
        ->where('filters.cefr', 'A1')
    );
});

test('pokedex can search words by keyword', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('pokedex', ['search' => 'achieve']));

    $response->assertStatus(200);
    $response->assertInertia(fn ($page) => $page
        ->component('Pokedex/Index')
        ->where('filters.search', 'achieve')
    );
});

test('pokedex can filter words by part of speech (pos)', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('pokedex', ['pos' => 'verb']));

    $response->assertStatus(200);
    $response->assertInertia(fn ($page) => $page
        ->component('Pokedex/Index')
        ->where('filters.pos', 'verb')
    );
});

