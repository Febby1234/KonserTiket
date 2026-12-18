<?php

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;

uses(LazilyRefreshDatabase::class);

it('shows the verification notice and resends through Supabase Auth', function () {
    configureSupabaseAuthForTests();
    Http::fake([
        '*/auth/v1/resend*' => Http::response([], 200),
    ]);

    $user = User::factory()->unverified()->create();

    $this->withSession(['supabase_pending_email' => $user->email])
        ->get(route('verification.notice'))
        ->assertOk()
        ->assertSeeText($user->email);

    $this->post(route('verification.send'), ['email' => $user->email])
        ->assertRedirect(route('verification.notice'));

    Http::assertSent(fn (ClientRequest $request): bool => $request->method() === 'POST'
        && str_contains($request->url(), '/auth/v1/resend')
        && $request->hasHeader('apikey', 'test-publishable-key')
        && $request->hasHeader('Authorization', 'Bearer test-publishable-key')
        && $request['type'] === 'signup'
        && $request['email'] === $user->email
    );
});

it('creates a Laravel session after Supabase confirms the email', function () {
    configureSupabaseAuthForTests();
    Http::fake([
        '*/auth/v1/user' => Http::response([
            'id' => 'e83eec43-0b8e-4f76-b25b-f5b51fd2b5d9',
            'email' => 'confirmed@example.com',
            'email_confirmed_at' => now()->toISOString(),
            'user_metadata' => ['full_name' => 'Confirmed User'],
        ], 200),
    ]);

    $response = $this->postJson(route('supabase.session'), [
        'access_token' => 'confirmed-access-token',
        'refresh_token' => 'confirmed-refresh-token',
    ]);

    $response->assertOk()->assertJsonPath('redirect', route('home'));
    $this->assertAuthenticated();
    $this->assertDatabaseHas('users', [
        'supabase_user_id' => 'e83eec43-0b8e-4f76-b25b-f5b51fd2b5d9',
        'email' => 'confirmed@example.com',
        'name' => 'Confirmed User',
    ]);
});

it('rejects the callback when Supabase has not confirmed the email', function () {
    configureSupabaseAuthForTests();
    Http::fake([
        '*/auth/v1/user' => Http::response([
            'id' => 'e83eec43-0b8e-4f76-b25b-f5b51fd2b5d9',
            'email' => 'pending@example.com',
            'email_confirmed_at' => null,
            'user_metadata' => ['name' => 'Pending User'],
        ], 200),
    ]);

    $this->postJson(route('supabase.session'), ['access_token' => 'pending-access-token'])
        ->assertForbidden()
        ->assertJsonPath('message', 'Email belum terverifikasi.');

    $this->assertGuest();
});
