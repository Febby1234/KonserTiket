<?php

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

it('requires a verified account to access the booking page', function () {
    $this->get('/')
        ->assertRedirect(route('login'));

    $response = $this->actingAs(User::factory()->create())->get('/');

    $response
        ->assertStatus(200)
        ->assertSee('Pesan Tiket Konser — konser.in')
        ->assertSee('name="name"', false)
        ->assertSee('name="email"', false)
        ->assertSee('name="phone"', false)
        ->assertSee('name="event"', false)
        ->assertSee('name="ticket_type"', false)
        ->assertSee('id="summary-total"', false);
});
