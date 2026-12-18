<?php

use App\Models\Booking;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;

uses(LazilyRefreshDatabase::class);

it('requires authentication to view a profile', function () {
    $this->get(route('profile.show'))->assertRedirect(route('login'));
});

it('renders the authenticated profile form', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('name="email"', false)
        ->assertSee($user->email);
});

it('renders the profile page without raw Blade directives', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('profile.show'))
        ->assertOk()
        ->assertSeeText('Profil')
        ->assertDontSee('@endsection');
});

it('updates the authenticated user profile through Supabase Auth', function () {
    configureSupabaseAuthForTests();
    $user = User::factory()->create([
        'name' => 'Ayu Lama',
        'email' => 'ayu@example.com',
    ]);

    Http::fake([
        '*/auth/v1/token*' => Http::response([
            'access_token' => 'fresh-access-token',
            'refresh_token' => 'fresh-refresh-token',
        ], 200),
        '*/auth/v1/user' => Http::response([], 200),
    ]);

    $response = $this->actingAs($user)->withSession(['supabase_refresh_token' => 'old-refresh-token'])
        ->put(route('profile.update'), [
            'name' => 'Ayu Baru',
            'email' => 'ayu@example.com',
            'password' => '',
            'password_confirmation' => '',
        ]);

    $response->assertRedirect(route('profile.show'));
    $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'Ayu Baru', 'email' => 'ayu@example.com']);

    Http::assertSent(fn (ClientRequest $request): bool =>
        $request->method() === 'PUT'
        && str_contains($request->url(), '/auth/v1/user')
        && $request['data']['name'] === 'Ayu Baru'
    );
});

it('asks Supabase to change the email and keeps the current email until confirmation', function () {
    configureSupabaseAuthForTests();
    $verifiedAt = now()->startOfSecond();
    $user = User::factory()->create([
        'email' => 'ayu@example.com',
        'email_verified_at' => $verifiedAt,
    ]);

    Http::fake([
        '*/auth/v1/token*' => Http::response([
            'access_token' => 'fresh-access-token',
            'refresh_token' => 'fresh-refresh-token',
        ], 200),
        '*/auth/v1/user' => Http::response([], 200),
    ]);

    $response = $this->actingAs($user)->withSession(['supabase_refresh_token' => 'old-refresh-token'])
        ->put(route('profile.update'), [
            'name' => $user->name,
            'email' => 'ayu.baru@example.com',
            'password' => '',
            'password_confirmation' => '',
        ]);

    $response->assertRedirect(route('profile.show'));
    $this->assertDatabaseHas('users', [
        'id' => $user->id,
        'email' => 'ayu@example.com',
        'email_verified_at' => $verifiedAt,
    ]);
    $response->assertSessionHas('supabase_pending_email', 'ayu.baru@example.com');
});

it('keeps the profile when Supabase rejects the account deletion password', function () {
    configureSupabaseAuthForTests();
    $user = User::factory()->create();

    Http::fake([
        '*/auth/v1/token*' => Http::response(['msg' => 'Invalid login credentials'], 400),
    ]);

    $this->actingAs($user)->delete(route('profile.destroy'), ['password' => 'wrong-password'])
        ->assertSessionHasErrors('password');

    $this->assertModelExists($user);
});

it('deletes the Supabase account and associated bookings after password confirmation', function () {
    configureSupabaseAuthForTests();
    $user = User::factory()->create([
        'email' => 'delete@example.com',
        'password' => 'secure-password',
        'supabase_user_id' => 'c5f07ea7-1338-4a09-9fe0-66d33ca92af7',
    ]);
    $booking = Booking::factory()->for($user)->create();

    Http::fake([
        '*/auth/v1/token*' => Http::response([
            'access_token' => 'confirmed-access-token',
            'refresh_token' => 'confirmed-refresh-token',
        ], 200),
        '*/auth/v1/admin/users/*' => Http::response([], 200),
    ]);

    $response = $this->actingAs($user)->delete(route('profile.destroy'), ['password' => 'secure-password']);

    $response->assertRedirect(route('login'));
    $this->assertModelMissing($user);
    $this->assertModelMissing($booking);
    $this->assertGuest();

    Http::assertSent(fn (ClientRequest $request): bool =>
        $request->method() === 'DELETE'
        && str_contains($request->url(), '/auth/v1/admin/users/c5f07ea7-1338-4a09-9fe0-66d33ca92af7')
    );
});
