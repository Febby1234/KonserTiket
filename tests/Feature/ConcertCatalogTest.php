<?php

use App\Models\Concert;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\ConcertSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

it('renders available concerts from the Supabase catalog on the booking page', function () {
    $this->travelTo(Carbon::parse('2027-01-01T12:00:00+07:00'));
    config([
        'services.supabase.url' => 'https://project.supabase.co',
        'services.supabase.key' => 'sb_publishable_test',
    ]);
    Concert::factory()->create(['slug' => 'pestapora']);
    Concert::factory()->create(['slug' => 'inactive', 'is_active' => false]);
    Concert::factory()->create(['slug' => 'expired', 'editable_until' => now()->subSecond()]);

    $response = $this->actingAs(User::factory()->create())->get(route('home'));

    $response->assertOk()
        ->assertSee('value="pestapora"', false)
        ->assertSeeText('Pestapora 2027 — Jakarta')
        ->assertDontSee('value="inactive"', false)
        ->assertDontSee('value="expired"', false)
        ->assertSee('data-supabase-url="https://project.supabase.co"', false)
        ->assertSee('data-supabase-key="sb_publishable_test"', false);
});

it('returns available concerts from the database through the live catalog endpoint', function () {
    $this->travelTo(Carbon::parse('2027-01-01T12:00:00+07:00'));
    Concert::factory()->create(['slug' => 'pestapora']);
    Concert::factory()->create(['slug' => 'inactive', 'is_active' => false]);

    $response = $this->actingAs(User::factory()->create())->getJson(route('concerts.live'));

    $response->assertOk()
        ->assertJsonPath('0.slug', 'pestapora')
        ->assertJsonPath('0.regular_price', 450000)
        ->assertJsonCount(1);
    expect($response->headers->get('Cache-Control'))->toContain('no-store');
});

it('explains when no available concerts are stored in the database', function () {
    $this->travelTo(Carbon::parse('2027-01-01T12:00:00+07:00'));

    $this->actingAs(User::factory()->create())->get(route('home'))
        ->assertOk()
        ->assertSeeText('Belum ada konser tersedia.')
        ->assertSee('<button class="submit-button" type="submit" disabled>', false);

    $this->actingAs(User::factory()->create())->getJson(route('concerts.live'))
        ->assertOk()
        ->assertJsonCount(0);
});

it('seeds configured concerts without overwriting existing Supabase rows', function () {
    Concert::factory()->create([
        'slug' => 'pestapora',
        'title' => 'Updated title',
    ]);

    $this->seed(ConcertSeeder::class);

    $this->assertDatabaseCount('concerts', count(config('concerts')));
    $this->assertDatabaseHas('concerts', [
        'slug' => 'pestapora',
        'title' => 'Updated title',
    ]);
});

it('does not expose concert administration routes', function () {
    $this->get('/admin/concerts')->assertNotFound();
});
