<?php

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(LazilyRefreshDatabase::class);

it('registers a user', function () {
    Notification::fake();

    $response = $this->post(route('register.store'), [
        'name' => 'Ayu Pratama',
        'email' => 'ayu@example.com',
        'password' => 'secure-password',
        'password_confirmation' => 'secure-password',
    ]);

    $response->assertRedirect(route('home'));
    $this->assertAuthenticated();
    $user = User::where('email', 'ayu@example.com')->firstOrFail();
    $this->assertDatabaseHas('users', [
        'email' => 'ayu@example.com',
        'email_verified_at' => null,
    ]);
    Notification::assertNothingSent();
    $this->get(route('home'))->assertOk();
});

it('allows an account with an unverified email to access the booking page', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)
        ->get(route('home'))
        ->assertOk();

    $this->actingAs($user)
        ->post(route('bookings.store'), [])
        ->assertSessionHasErrors(['name', 'email', 'phone', 'event', 'ticket_type', 'quantity']);

    $this->assertDatabaseEmpty('bookings');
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
