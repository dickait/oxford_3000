<?php

use App\Models\ToeflPracticeSession;
use App\Models\ToeflQuestion;
use App\Models\ToeflSkill;
use App\Models\User;

test('unauthenticated users cannot access toefl theory or practice', function () {
    $this->get(route('toefl.theory'))->assertRedirect(route('login'));
    $this->get(route('toefl.theory.structure'))->assertRedirect(route('login'));
    $this->get(route('toefl.practice'))->assertRedirect(route('login'));
    $this->get(route('toefl.practice.structure'))->assertRedirect(route('login'));
});

test('general toefl theory and practice routes redirect to specific structure routes', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('toefl.theory'))
        ->assertRedirect(route('toefl.theory.structure'));

    $this->actingAs($user)->get(route('toefl.practice'))
        ->assertRedirect(route('toefl.practice.structure'));
});

test('authenticated users can view toefl structure theory codex', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('toefl.theory.structure'));

    $response->assertStatus(200);
    $response->assertInertia(fn ($page) => $page
        ->component('Toefl/Theory')
        ->has('theory.clusters', 6)
        ->where('activeSection', 'structure')
    );
});

test('authenticated users can view toefl structure practice dashboard', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('toefl.practice.structure'));

    $response->assertStatus(200);
    $response->assertInertia(fn ($page) => $page
        ->component('Toefl/Structure/Dashboard')
        ->has('stats')
        ->has('skills')
        ->where('activeSection', 'structure')
    );
});

test('authenticated users can access play exam and session history pages', function () {
    $user = User::factory()->create();

    // Play exam page
    $this->actingAs($user)->get(route('toefl.practice.structure.play'))
        ->assertStatus(200)
        ->assertInertia(fn ($page) => $page
            ->component('Toefl/Structure/Play')
            ->has('skills')
            ->has('initialQuestions')
        );

    // History page
    $this->actingAs($user)->get(route('toefl.practice.structure.history'))
        ->assertStatus(200)
        ->assertInertia(fn ($page) => $page
            ->component('Toefl/Structure/History')
            ->has('sessions')
        );
});

test('users can fetch practice questions via api', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->getJson(route('toefl.api.questions', ['limit' => 5]));

    $response->assertStatus(200)
        ->assertJsonStructure([
            'status',
            'questions' => [
                '*' => ['id', 'type', 'sentence', 'options', 'trap_type'],
            ],
            'count',
        ]);
});

test('users can submit practice session and receive persistent score and analytics', function () {
    $user = User::factory()->create();
    $question = ToeflQuestion::first();

    if (!$question) {
        $skill = ToeflSkill::firstOrCreate([
            'module_code' => 'MOD-1.1',
            'title' => 'Skill 1',
        ]);
        $question = ToeflQuestion::create([
            'skill_id' => $skill->id,
            'sentence' => 'Sample sentence _______ here.',
            'options' => [
                ['id' => 'A', 'text' => 'Option A'],
                ['id' => 'B', 'text' => 'Option B'],
            ],
            'correct_answer' => 'A',
        ]);
    }

    $response = $this->actingAs($user)->postJson(route('toefl.api.practice.submit'), [
        'section' => 'structure',
        'session_type' => 'standard',
        'time_spent_seconds' => 45,
        'answers' => [
            [
                'question_id' => $question->id,
                'answer' => $question->correct_answer,
                'time_taken' => 10,
            ],
        ],
    ]);

    $response->assertStatus(200)
        ->assertJson([
            'status' => 'success',
            'result' => [
                'total_questions' => 1,
                'correct_count' => 1,
                'accuracy_percentage' => 100,
                'toefl_scaled_score' => 68,
            ],
        ]);

    $this->assertDatabaseHas('toefl_practice_sessions', [
        'user_id' => $user->id,
        'total_questions' => 1,
        'correct_count' => 1,
    ]);

    // Verify practice dashboard loads with answered questions without query exceptions
    $this->actingAs($user)->get(route('toefl.practice.structure'))
        ->assertStatus(200)
        ->assertInertia(fn ($page) => $page
            ->component('Toefl/Structure/Dashboard')
            ->where('stats.total_sessions', 1)
            ->where('stats.total_questions', 1)
            ->where('stats.total_correct', 1)
        );
});

test('users can retrieve detailed review of their practice session', function () {
    $user = User::factory()->create();
    $session = ToeflPracticeSession::create([
        'user_id' => $user->id,
        'section' => 'structure',
        'session_type' => 'standard',
        'total_questions' => 10,
        'correct_count' => 8,
        'accuracy_percentage' => 80.0,
        'toefl_scaled_score' => 55,
        'time_spent_seconds' => 300,
        'completed_at' => now(),
    ]);

    $response = $this->actingAs($user)->getJson(route('toefl.api.practice.session', $session->id));

    $response->assertStatus(200)
        ->assertJson([
            'status' => 'success',
            'review' => [
                'id' => $session->id,
                'accuracy_percentage' => 80,
                'toefl_scaled_score' => 55,
            ],
        ]);
});

test('ollama model discovery endpoint returns structured response', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->getJson(route('toefl.api.llm.models', ['host' => 'http://127.0.0.1:11434']));

    $response->assertStatus(200)
        ->assertJsonStructure(['status', 'host', 'models']);
});

test('questions are served sequentially with Part A first and Part B second matching the ratio', function () {
    $this->seed(\Database\Seeders\ToeflSkillSeeder::class);
    $this->seed(\Database\Seeders\ToeflQuestionSeeder::class);

    $service = app(\App\Services\ToeflPracticeService::class);

    // Test with 5 questions: 2 Part A, 3 Part B
    $questions5 = $service->getQuestions('structure', null, null, 5);
    expect($questions5)->toHaveCount(5);
    expect($questions5[0]['type'])->toBe('part_a');
    expect($questions5[1]['type'])->toBe('part_a');
    expect($questions5[2]['type'])->toBe('part_b');
    expect($questions5[3]['type'])->toBe('part_b');
    expect($questions5[4]['type'])->toBe('part_b');

    // Test with 15 questions: 6 Part A, 9 Part B
    $questions15 = $service->getQuestions('structure', null, null, 15);
    expect($questions15)->toHaveCount(15);
    $types = array_column($questions15, 'type');
    expect(array_slice($types, 0, 6))->toBe(array_fill(0, 6, 'part_a'));
    expect(array_slice($types, 6, 9))->toBe(array_fill(0, 9, 'part_b'));
});

