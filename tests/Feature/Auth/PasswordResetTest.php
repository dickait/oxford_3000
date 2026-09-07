<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

test('forgot password screen can be rendered', function () {
    $response = $this->get('/forgot-password');

    $response->assertStatus(200);
});

test('account can be found and returns security question', function () {
    $user = User::factory()->create([
        'security_question' => 'Apa nama hewan peliharaan pertamamu?',
        'security_answer' => Hash::make('milo'),
    ]);

    $response = $this->postJson(route('password.find'), [
        'email' => $user->email,
    ]);

    $response
        ->assertStatus(200)
        ->assertJson([
            'success' => true,
            'question' => 'Apa nama hewan peliharaan pertamamu?',
        ]);
});

test('account lookup fails for non-existent email', function () {
    $response = $this->postJson(route('password.find'), [
        'email' => 'nonexistent@example.com',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['email']);
});

test('security answer can be verified and generates reset token', function () {
    $user = User::factory()->create([
        'security_question' => 'Apa nama hewan peliharaan pertamamu?',
        'security_answer' => Hash::make('milo'),
    ]);

    $response = $this->postJson(route('password.verify_answer'), [
        'email' => $user->email,
        'security_answer' => 'Milo', // Case insensitive test
    ]);

    $response
        ->assertStatus(200)
        ->assertJsonStructure(['success', 'token']);
});

test('security answer verification fails with wrong answer', function () {
    $user = User::factory()->create([
        'security_question' => 'Apa nama hewan peliharaan pertamamu?',
        'security_answer' => Hash::make('milo'),
    ]);

    $response = $this->postJson(route('password.verify_answer'), [
        'email' => $user->email,
        'security_answer' => 'Wrong Answer',
    ]);

    $response
        ->assertStatus(422)
        ->assertJsonValidationErrors(['security_answer']);
});

test('password can be reset with valid token session', function () {
    $user = User::factory()->create([
        'security_question' => 'Apa nama hewan peliharaan pertamamu?',
        'security_answer' => Hash::make('milo'),
    ]);

    // Step 2: Verify answer
    $verifyResponse = $this->postJson(route('password.verify_answer'), [
        'email' => $user->email,
        'security_answer' => 'milo',
    ]);

    $token = $verifyResponse->json('token');

    // Step 3: Reset password
    $response = $this->post(route('password.reset_question'), [
        'token' => $token,
        'password' => 'new-password-123',
        'password_confirmation' => 'new-password-123',
    ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('login'));

    $this->assertTrue(Hash::check('new-password-123', $user->fresh()->password));
});
