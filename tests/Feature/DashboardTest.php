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
        ->has('allTiers')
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

test('dashboard includes daily study activity chart data grouped by pos', function () {
    $user = User::factory()->create();

    $nounWord = \App\Models\Word::create(['headword' => 'book', 'clean_word' => 'book']);
    $nounSense = \App\Models\WordSense::create([
        'word_id' => $nounWord->id,
        'pos' => 'noun',
        'cefr' => 'A1',
        'meaning_id' => 'buku',
        'example_en' => 'Read a book.',
        'example_id' => 'Baca buku.',
    ]);

    $verbWord = \App\Models\Word::create(['headword' => 'run', 'clean_word' => 'run']);
    $verbSense = \App\Models\WordSense::create([
        'word_id' => $verbWord->id,
        'pos' => 'verb',
        'cefr' => 'A1',
        'meaning_id' => 'berlari',
        'example_en' => 'Run fast.',
        'example_id' => 'Lari cepat.',
    ]);

    // Create 2 noun logs and 1 verb log today
    \App\Models\StudyLog::create([
        'user_id' => $user->id,
        'word_sense_id' => $nounSense->id,
        'studied_date' => now()->toDateString(),
        'session_type' => 'learn',
    ]);
    \App\Models\StudyLog::create([
        'user_id' => $user->id,
        'word_sense_id' => $verbSense->id,
        'studied_date' => now()->toDateString(),
        'session_type' => 'learn',
    ]);

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('Dashboard')
        ->has('chartData')
        ->where('chartData.range', '7d')
        ->where('chartData.totalDays', 7)
        ->where('chartData.totalWords', 2)
        ->where('chartData.activeDays', 1)
        ->where('chartData.maxDailyCount', 2)
        ->has('chartData.days')
        ->has('chartData.posSummary')
    );
});

test('dashboard filters chart data based on query range preset and custom range', function () {
    $user = User::factory()->create();

    // 30 days preset
    $response30d = $this->actingAs($user)->get(route('dashboard', ['chart_range' => '30d']));
    $response30d->assertOk();
    $response30d->assertInertia(fn ($page) => $page
        ->where('chartData.range', '30d')
        ->where('chartData.totalDays', 30)
    );

    // 7 days preset
    $response7d = $this->actingAs($user)->get(route('dashboard', ['chart_range' => '7d']));
    $response7d->assertOk();
    $response7d->assertInertia(fn ($page) => $page
        ->where('chartData.range', '7d')
        ->where('chartData.totalDays', 7)
    );

    // 3 days preset
    $response3d = $this->actingAs($user)->get(route('dashboard', ['chart_range' => '3d']));
    $response3d->assertOk();
    $response3d->assertInertia(fn ($page) => $page
        ->where('chartData.range', '3d')
        ->where('chartData.totalDays', 3)
    );

    // Custom range
    $start = now()->subDays(4)->toDateString();
    $end = now()->toDateString();
    $responseCustom = $this->actingAs($user)->get(route('dashboard', [
        'chart_range' => 'custom',
        'start_date' => $start,
        'end_date' => $end,
    ]));
    $responseCustom->assertOk();
    $responseCustom->assertInertia(fn ($page) => $page
        ->where('chartData.range', 'custom')
        ->where('chartData.totalDays', 5)
    );
});

test('dashboard executes minimal queries with static cache and consolidated aggregations', function () {
    $user = User::factory()->create();

    // Populate cache on first request or test warm request
    $this->actingAs($user)->get(route('dashboard'));

    \Illuminate\Support\Facades\DB::flushQueryLog();
    \Illuminate\Support\Facades\DB::enableQueryLog();

    $response = $this->actingAs($user)->get(route('dashboard'));
    $response->assertOk();

    $queries = \Illuminate\Support\Facades\DB::getQueryLog();

    // From previously ~33 queries down to ~5 queries on warm cache
    expect(count($queries))->toBeLessThanOrEqual(6);
});

