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
        ->has('studyCalendar')
        ->where('stats.level', 2)
        ->where('stats.streakCount', 3)
    );
});

test('dashboard includes monthly study calendar data with active days and words', function () {
    $user = User::factory()->create();

    $word = \App\Models\Word::create(['headword' => 'habit', 'clean_word' => 'habit']);
    $sense = \App\Models\WordSense::create([
        'word_id' => $word->id,
        'pos' => 'noun',
        'cefr' => 'A2',
        'meaning_id' => 'kebiasaan',
        'example_en' => 'Good habit.',
        'example_id' => 'Kebiasaan baik.',
    ]);

    \App\Models\StudyLog::create([
        'user_id' => $user->id,
        'word_sense_id' => $sense->id,
        'studied_date' => now()->toDateString(),
        'session_type' => 'learn',
    ]);

    $response = $this->actingAs($user)->get(route('dashboard'));

    $todayKey = now()->toDateString();

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('Dashboard')
        ->where('studyCalendar.activeDaysCount', 1)
        ->where('studyCalendar.totalWordsThisMonth', 1)
        ->has("studyCalendar.days.{$todayKey}")
        ->where("studyCalendar.days.{$todayKey}.0.word", 'habit')
        ->where("studyCalendar.days.{$todayKey}.0.meaning", 'kebiasaan')
    );
});
