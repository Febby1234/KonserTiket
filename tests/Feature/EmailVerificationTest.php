<?php

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

it('allows an account with an unverified email to access the booking page', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)
        ->get(route('home'))
        ->assertOk();
});

it('does not expose email verification routes', function () {
    $this->get('/email/verify')->assertNotFound();
});
