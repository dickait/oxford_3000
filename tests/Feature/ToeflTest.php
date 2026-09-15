<?php

use App\Models\User;

test('unauthenticated users cannot access toefl theory or practice', function () {
    $this->get(route('toefl.theory'))->assertRedirect(route('login'));
    $this->get(route('toefl.practice'))->assertRedirect(route('login'));
});

test('authenticated users can view toefl theory codex', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('toefl.theory'));

    $response->assertStatus(200);
    $response->assertInertia(fn ($page) => $page
        ->component('Toefl/Theory')
        ->has('theory.clusters', 6)
        ->where('activeSection', 'structure')
    );
});

test('toefl theory modules contain essential pedagogical properties', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('toefl.theory'));

    $response->assertStatus(200);
    $response->assertInertia(function ($page) {
        $clusters = $page->toArray()['props']['theory']['clusters'];
        expect($clusters)->toHaveCount(6);

        // Check cluster 1
        $cluster1 = $clusters[0];
        expect($cluster1)->toHaveKeys(['id', 'title', 'icon', 'modules']);
        expect($cluster1['modules'])->not->toBeEmpty();

        $module1 = $cluster1['modules'][0];
        expect($module1)->toHaveKeys(['code', 'title', 'formula', 'trap', 'triggers', 'examples', 'elimination']);
        expect($module1['triggers'])->toBeArray();
        expect($module1['examples'])->toBeArray();
    });
});

test('authenticated users can view toefl practice engine', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('toefl.practice'));

    $response->assertStatus(200);
    $response->assertInertia(fn ($page) => $page
        ->component('Toefl/Practice')
        ->has('practice.questions', 20)
        ->where('activeSection', 'structure')
    );
});

test('toefl practice contains both part a and part b questions with complete metadata', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('toefl.practice'));

    $response->assertStatus(200);
    $response->assertInertia(function ($page) {
        $questions = $page->toArray()['props']['practice']['questions'];
        expect($questions)->toHaveCount(20);

        $partA = array_filter($questions, fn ($q) => $q['type'] === 'part_a');
        $partB = array_filter($questions, fn ($q) => $q['type'] === 'part_b');

        expect(count($partA))->toBe(10);
        expect(count($partB))->toBe(10);

        // Verify Part A question structure
        $firstA = reset($partA);
        expect($firstA)->toHaveKeys(['id', 'type', 'cluster_id', 'sentence', 'options', 'correct', 'trap_type', 'explanation']);
        expect($firstA['options'])->toHaveCount(4);

        // Verify Part B question structure
        $firstB = reset($partB);
        expect($firstB)->toHaveKeys(['id', 'type', 'cluster_id', 'sentence', 'underlines', 'correct', 'fix', 'trap_type', 'explanation']);
        expect($firstB['underlines'])->toHaveCount(4);
    });
});
