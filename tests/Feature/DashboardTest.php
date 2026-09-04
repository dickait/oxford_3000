<?php

use App\Models\User;

test('dashboard screen can be rendered for authenticated users', function () {
    $user = User::factory()->create([
        'xp' => 120,
        'level' => 2,
        'streak_count' => 3,
    ]);

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertStatus(200);
    $response->assertInertia(fn ($page) => $page
        ->component('Dashboard')
        ->has('stats')
        ->has('cefrStats')
        ->has('recommendedWords')
        ->where('stats.level', 2)
        ->where('stats.streakCount', 3)
    );
});
