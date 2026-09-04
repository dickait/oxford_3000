<?php

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

test('authenticated user can request audio pronunciation and cache it', function () {
    Storage::fake('local');
    Http::fake([
        '*translate_tts*' => Http::response(str_repeat('A', 500), 200, ['Content-Type' => 'audio/mpeg']),
    ]);

    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('audio.pronounce', [
        'word' => 'achieve',
        'accent' => 'us',
    ]));

    $response->assertStatus(200);
    $response->assertHeader('Content-Type', 'audio/mpeg');
    Storage::disk('local')->assertExists('audio/us_achieve.mp3');
});

test('audio proxy serves cached audio if it already exists', function () {
    Storage::fake('local');
    Storage::disk('local')->put('audio/us_achieve.mp3', str_repeat('B', 300));
    Http::fake(); // Harusnya tidak dipanggil

    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('audio.pronounce', [
        'word' => 'achieve',
        'accent' => 'us',
    ]));

    $response->assertStatus(200);
    $response->assertHeader('Content-Type', 'audio/mpeg');
    Http::assertNothingSent();
});

test('audio proxy validates required word parameter', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('audio.pronounce'));

    $response->assertSessionHasErrors(['word']);
});

test('unauthenticated user cannot access audio proxy', function () {
    $response = $this->get(route('audio.pronounce', ['word' => 'achieve']));

    $response->assertRedirect(route('login'));
});
