<?php

use App\Models\User;

test('unauthenticated users cannot access admin user management', function () {
    $response = $this->get(route('admin.users.index'));

    $response->assertRedirect(route('login'));
});

test('regular users receive 403 forbidden when accessing admin user management', function () {
    $regularUser = User::factory()->create([
        'role' => User::ROLE_USER,
        'is_active' => true,
    ]);

    $response = $this->actingAs($regularUser)->get(route('admin.users.index'));

    $response->assertStatus(403);
});

test('super admin can access admin user management screen', function () {
    $superAdmin = User::factory()->create([
        'email' => 'dickaariptian@gmail.com',
        'role' => User::ROLE_SUPER_ADMIN,
        'is_active' => true,
    ]);

    $response = $this->actingAs($superAdmin)->get(route('admin.users.index'));

    $response->assertStatus(200);
    $response->assertInertia(fn ($page) => $page
        ->component('Admin/Users/Index')
        ->has('users')
        ->has('stats')
        ->has('filters')
        ->has('availableRoles')
    );
});

test('super admin can create new user through admin panel', function () {
    $superAdmin = User::factory()->create([
        'role' => User::ROLE_SUPER_ADMIN,
        'is_active' => true,
    ]);

    $response = $this->actingAs($superAdmin)->post(route('admin.users.store'), [
        'name' => 'Budi Santoso',
        'email' => 'budi@example.com',
        'password' => 'Password123!',
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('users', [
        'email' => 'budi@example.com',
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
    ]);
});

test('master super admin cannot be downgraded or deactivated', function () {
    $masterAdmin = User::factory()->create([
        'email' => 'dickaariptian@gmail.com',
        'role' => User::ROLE_SUPER_ADMIN,
        'is_active' => true,
    ]);

    $anotherSuperAdmin = User::factory()->create([
        'role' => User::ROLE_SUPER_ADMIN,
        'is_active' => true,
    ]);

    $response = $this->actingAs($anotherSuperAdmin)->put(route('admin.users.update', $masterAdmin->id), [
        'name' => 'Master Super Admin',
        'email' => 'dickaariptian@gmail.com',
        'role' => User::ROLE_USER,
        'is_active' => false,
    ]);

    $response->assertSessionHasErrors(['role']);
    $masterAdmin->refresh();
    expect($masterAdmin->role)->toBe(User::ROLE_SUPER_ADMIN)
        ->and($masterAdmin->is_active)->toBeTrue();
});

test('user cannot deactivate their own account', function () {
    $superAdmin = User::factory()->create([
        'role' => User::ROLE_SUPER_ADMIN,
        'is_active' => true,
    ]);

    $response = $this->actingAs($superAdmin)->patch(route('admin.users.status', $superAdmin->id));

    $response->assertSessionHasErrors(['error']);
    $superAdmin->refresh();
    expect($superAdmin->is_active)->toBeTrue();
});

test('inactive users are automatically logged out by CheckActiveUser middleware', function () {
    $user = User::factory()->create([
        'is_active' => false,
    ]);

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertRedirect(route('login'));
    $this->assertGuest();
});
