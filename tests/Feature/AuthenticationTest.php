<?php

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(LazilyRefreshDatabase::class);

it('offers Google sign-in on the login and registration pages', function () {
    configureSupabaseAuthForTests();

    $this->get(route('login'))
        ->assertOk()
        ->assertSee('data-supabase-google-sign-in', false)
        ->assertSee('Lanjutkan dengan Google')
        ->assertSee(route('supabase.callback'), false);

    $this->get(route('register'))
        ->assertOk()
        ->assertSee('data-supabase-google-sign-in', false);
});

it('registers a user through Supabase Auth and asks them to verify their email', function () {
    configureSupabaseAuthForTests();
    Http::fake([
        '*/auth/v1/signup*' => Http::response([
            'id' => '5a620e7c-a953-4ff2-85b5-4c8758e57e1c',
            'email' => 'ayu@example.com',
        ], 200),
    ]);

    $response = $this->post(route('register.store'), [
        'name' => 'Ayu Pratama',
        'email' => 'ayu@example.com',
        'password' => 'secure-password',
        'password_confirmation' => 'secure-password',
    ]);

    $response->assertRedirect(route('verification.notice'));
    $this->assertGuest();
    $response->assertSessionHas('supabase_pending_email', 'ayu@example.com');
    $this->assertDatabaseMissing('users', ['email' => 'ayu@example.com']);

    Http::assertSentCount(1);
});

it('blocks an account with an unverified email from booking', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)
        ->get(route('home'))
        ->assertRedirect(route('verification.notice'));

    $this->actingAs($user)
        ->post(route('bookings.store'), [])
        ->assertRedirect(route('verification.notice'));

    $this->assertDatabaseEmpty('bookings');
});

it('logs in with a confirmed Supabase account and links its local account', function () {
    configureSupabaseAuthForTests();
    $user = User::factory()->create([
        'email' => 'member@example.com',
        'password' => 'secure-password',
    ]);

    Http::fake([
        '*/auth/v1/token*' => Http::response([
            'access_token' => 'test-access-token',
            'refresh_token' => 'test-refresh-token',
        ], 200),
        '*/auth/v1/user' => Http::response([
            'id' => '8fd8c67a-cc33-49db-8e13-6d2599c81a6b',
            'email' => 'member@example.com',
            'email_confirmed_at' => now()->toISOString(),
            'user_metadata' => ['name' => $user->name],
        ], 200),
    ]);

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'secure-password',
    ]);

    $response->assertRedirect(route('home'));
    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->supabase_user_id)->toBe('8fd8c67a-cc33-49db-8e13-6d2599c81a6b')
        ->and($user->fresh()->email_verified_at)->not->toBeNull();
});

it('redirects an unconfirmed Supabase account to the verification notice', function () {
    configureSupabaseAuthForTests();
    Http::preventStrayRequests();
    Http::fake([
        '*/auth/v1/token*' => Http::response([
            'error' => 'invalid_grant',
            'error_description' => 'Email not confirmed',
            'code' => 'email_not_confirmed',
        ], 400),
    ]);

    $response = $this->post(route('login.store'), [
        'email' => 'unverified@example.com',
        'password' => 'secure-password',
    ]);

    $response->assertRedirect(route('verification.notice'));
    $this->assertGuest();
    $response->assertSessionHas('supabase_pending_email', 'unverified@example.com');
});

it('offers a verification resend path when Supabase rejects login credentials', function () {
    configureSupabaseAuthForTests();
    Http::preventStrayRequests();
    Http::fake([
        '*/auth/v1/token*' => Http::response(['msg' => 'Invalid login credentials'], 400),
    ]);

    $response = $this->from(route('login'))->post(route('login.store'), [
        'email' => 'member@example.com',
        'password' => 'wrong-password',
    ]);

    $response->assertRedirect(route('login'));
    $response->assertSessionHasErrors('email')
        ->assertSessionHas('supabase_pending_email', 'member@example.com');
    $this->assertGuest();

    $this->get(route('login'))
        ->assertOk()
        ->assertSeeText('Belum menerima email verifikasi?')
        ->assertSee(route('verification.notice'));
});

it('shows a Supabase service error instead of a credential error on server failure', function () {
    configureSupabaseAuthForTests();
    Http::preventStrayRequests();
    Http::fake([
        '*/auth/v1/token*' => Http::response([], 503),
    ]);

    $this->from(route('login'))->post(route('login.store'), [
        'email' => 'member@example.com',
        'password' => 'secure-password',
    ])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors(['email' => 'Supabase Auth sedang tidak tersedia. Coba lagi beberapa saat.']);

    $this->assertGuest();
});

it('limits repeated login attempts for the same account and client', function () {
    configureSupabaseAuthForTests();
    Http::fake([
        '*/auth/v1/token*' => Http::response(['msg' => 'Invalid login credentials'], 400),
    ]);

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

it('logs out and invalidates the Laravel session', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('logout'));

    $response->assertRedirect(route('login'));
    $this->assertGuest();
});
