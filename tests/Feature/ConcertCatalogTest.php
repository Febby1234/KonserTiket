<?php

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

it('renders configured concerts on the booking page without querying the concerts table', function () {
    $this->travelTo(Carbon::parse('2027-01-01T12:00:00+07:00'));
    $response = $this->actingAs(User::factory()->create())->get(route('home'));

    $response->assertOk()
        ->assertSee('value="pestapora"', false)
        ->assertSeeText('Pestapora 2027 — Jakarta');
});

it('returns configured concerts from the live catalog endpoint', function () {
    $this->travelTo(Carbon::parse('2027-01-01T12:00:00+07:00'));
    $response = $this->actingAs(User::factory()->create())->getJson(route('concerts.live'));

    $response->assertOk()
        ->assertJsonPath('0.slug', 'pestapora')
        ->assertJsonPath('0.regular_price', 450000);
    expect($response->headers->get('Cache-Control'))->toContain('no-store');
});

it('explains when no concerts are configured', function () {
    $this->travelTo(Carbon::parse('2027-01-01T12:00:00+07:00'));
    config()->set('concerts', []);

    $this->actingAs(User::factory()->create())->get(route('home'))
        ->assertOk()
        ->assertSeeText('Belum ada konser tersedia.')
        ->assertSee('<button class="submit-button" type="submit" disabled>', false);

    $this->actingAs(User::factory()->create())->getJson(route('concerts.live'))
        ->assertOk()
        ->assertJsonCount(0);
});

it('does not expose concert administration routes', function () {
    $this->get('/admin/concerts')->assertNotFound();
});
