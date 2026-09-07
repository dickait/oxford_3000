<?php

use App\Models\User;

test('registration screen can be rendered', function () {
    $response = $this->get('/register');

    $response->assertStatus(200);
});

test('new users can register', function () {
    $response = $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'security_question' => User::SECURITY_QUESTIONS[0],
        'security_answer' => 'Milo',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('users can not register with invalid captcha when enabled', function () {
    config(['captcha.disable' => false]);

    $response = $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test2@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'security_question' => User::SECURITY_QUESTIONS[0],
        'security_answer' => 'Milo',
        'captcha' => 'invalid',
    ]);

    $this->assertGuest();
    $response->assertSessionHasErrors('captcha');
});
