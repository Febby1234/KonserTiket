<?php

use App\Models\Booking;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(LazilyRefreshDatabase::class);

it('requires authentication to view a profile', function () {
    $response = $this->get(route('profile.show'));

    $response->assertRedirect(route('login'));
});

it('renders the authenticated profile form', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('profile.edit'));

    $response->assertOk()
        ->assertSee('name="email"', false)
        ->assertSee($user->email);
});

it('renders the profile page without raw Blade directives', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('profile.show'))
        ->assertOk()
        ->assertSeeText('Profil')
        ->assertDontSee('@endsection');
});

it('updates only the authenticated user profile', function () {
    $user = User::factory()->create([
        'name' => 'Ayu Lama',
        'email' => 'ayu@example.com',
    ]);

    $response = $this->actingAs($user)->put(route('profile.update'), [
        'name' => 'Ayu Baru',
        'email' => 'ayu@example.com',
        'password' => '',
        'password_confirmation' => '',
    ]);

    $response->assertRedirect(route('profile.show'));
    $this->assertDatabaseHas('users', [
        'id' => $user->id,
        'name' => 'Ayu Baru',
        'email' => 'ayu@example.com',
    ]);
});

it('requires verification after changing the account email without sending a notification automatically', function () {
    Notification::fake();
    $verifiedAt = now()->startOfSecond();
    $user = User::factory()->create([
        'email' => 'ayu@example.com',
        'email_verified_at' => $verifiedAt,
    ]);

    $response = $this->actingAs($user)->put(route('profile.update'), [
        'name' => $user->name,
        'email' => 'ayu.baru@example.com',
        'password' => '',
        'password_confirmation' => '',
    ]);

    $response->assertRedirect(route('verification.notice'));
    $this->assertDatabaseHas('users', [
        'id' => $user->id,
        'email' => 'ayu.baru@example.com',
        'email_verified_at' => null,
    ]);
    expect($user->fresh()->email_verified_at)->toBeNull();
    Notification::assertNothingSent();
});

it('keeps the profile when account deletion password is incorrect', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->delete(route('profile.destroy'), [
        'password' => 'wrong-password',
    ]);

    $response->assertSessionHasErrors('password');
    $this->assertModelExists($user);
});

it('deletes the authenticated account after password confirmation', function () {
    $user = User::factory()->create([
        'password' => 'secure-password',
    ]);
    $booking = Booking::factory()->for($user)->create();

    $response = $this->actingAs($user)->delete(route('profile.destroy'), [
        'password' => 'secure-password',
    ]);

    $response->assertRedirect(route('home'));
    $this->assertModelMissing($user);
    $this->assertModelMissing($booking);
    $this->assertGuest();
});
