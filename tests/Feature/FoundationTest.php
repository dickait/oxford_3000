<?php

use App\Models\User;

test('unauthenticated users cannot view english foundations', function () {
    $response = $this->get(route('foundations.index'));

    $response->assertRedirect(route('login'));
});

test('authenticated users can view english foundations handbook', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('foundations.index'));

    $response->assertStatus(200);
    $response->assertInertia(fn ($page) => $page
        ->component('Foundation/Index')
        ->has('stages', 4)
        ->has('chapters', 18)
    );
});

test('foundations data contains necessary pedagogical fields', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('foundations.index'));

    $response->assertStatus(200);
    $response->assertInertia(fn ($page) => $page
        ->component('Foundation/Index')
        ->where('chapters.0.id', 1)
        ->has('chapters.0.title')
        ->has('chapters.0.problem')
        ->has('chapters.0.concept')
        ->has('chapters.0.examples')
        ->has('chapters.0.quiz')
        ->has('chapters.0.quizzes', 3)
    );
});

test('all eighteen chapters have exactly three reflex quiz questions', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('foundations.index'));

    $response->assertStatus(200);
    $response->assertInertia(function ($page) {
        $chapters = $page->toArray()['props']['chapters'];
        expect($chapters)->toHaveCount(18);
        foreach ($chapters as $chapter) {
            expect($chapter['quizzes'])->toHaveCount(3);
            foreach ($chapter['quizzes'] as $q) {
                expect($q)->toHaveKeys(['question', 'options']);
                expect($q['options'])->toHaveCount(2);
            }
        }
    });
});
