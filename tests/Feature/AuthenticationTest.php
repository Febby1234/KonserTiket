<?php

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

it('registers a user without granting admin privileges', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'Ayu Pratama',
        'email' => 'ayu@example.com',
        'password' => 'secure-password',
        'password_confirmation' => 'secure-password',
        'is_admin' => true,
    ]);

    $response->assertRedirect(route('profile.show'));
    $this->assertAuthenticated();
    $this->assertDatabaseHas('users', [
        'email' => 'ayu@example.com',
        'is_admin' => false,
    ]);
});

it('logs in with valid credentials', function () {
    $user = User::factory()->create([
        'email' => 'member@example.com',
        'password' => 'secure-password',
    ]);

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'secure-password',
    ]);

    $response->assertRedirect(route('home'));
    $this->assertAuthenticatedAs($user);
});

it('rejects invalid login credentials', function () {
    User::factory()->create([
        'email' => 'member@example.com',
        'password' => 'secure-password',
    ]);

    $response = $this->from(route('login'))->post(route('login.store'), [
        'email' => 'member@example.com',
        'password' => 'wrong-password',
    ]);

    $response->assertRedirect(route('login'));
    $response->assertSessionHasErrors('email');
    $this->assertGuest();
});

it('limits repeated login attempts for the same account and client', function () {
    User::factory()->create(['email' => 'limited@example.com']);

    foreach (range(1, 6) as $attempt) {
        $this->post(route('login.store'), [
            'email' => 'limited@example.com',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');
    }

    $this->post(route('login.store'), [
        'email' => 'limited@example.com',
        'password' => 'wrong-password',
    ])->assertTooManyRequests();
});

it('logs out and invalidates the authenticated session', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('logout'));

    $response->assertRedirect(route('home'));
    $this->assertGuest();
});

it('grants admin access through the explicit artisan command', function () {
    $user = User::factory()->create(['email' => 'promoted@example.com']);

    $this->artisan('app:make-admin', ['email' => $user->email])->assertExitCode(0);

    expect($user->fresh()->is_admin)->toBeTrue();
});
