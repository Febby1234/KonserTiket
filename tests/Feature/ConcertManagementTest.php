<?php

use App\Models\Concert;
use App\Models\User;
use Database\Seeders\ConcertSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

it('shows only active concerts in the live booking feed', function () {
    Concert::factory()->create(['slug' => 'live-show', 'is_active' => true]);
    Concert::factory()->create(['slug' => 'hidden-show', 'is_active' => false]);

    $response = $this->getJson(route('concerts.live'));

    $response->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.slug', 'live-show');
    expect($response->headers->get('Cache-Control'))->toContain('no-store');
});

it('renders active database concerts on the booking page', function () {
    Concert::factory()->create([
        'title' => 'Konser Tampil',
        'is_active' => true,
    ]);
    Concert::factory()->create([
        'title' => 'Konser Disembunyikan',
        'is_active' => false,
    ]);

    $response = $this->get(route('home'));

    $response->assertOk()
        ->assertSeeText('Konser Tampil')
        ->assertDontSeeText('Konser Disembunyikan');
});

it('explains when no active concerts are available for booking', function () {
    $response = $this->get(route('home'));

    $response->assertOk()
        ->assertSeeText('Belum ada konser aktif.')
        ->assertSee('<button class="submit-button" type="submit" disabled>', false);
});

it('seeds the current concert catalog without overwriting admin changes', function () {
    $concert = Concert::factory()->create([
        'slug' => 'pestapora',
        'title' => 'Judul Admin',
    ]);

    $this->seed(ConcertSeeder::class);

    $this->assertDatabaseCount('concerts', count(config('concerts')));
    $this->assertDatabaseHas('concerts', [
        'id' => $concert->id,
        'title' => 'Judul Admin',
    ]);
});

it('redirects guests away from concert management', function () {
    $response = $this->get(route('admin.concerts.index'));

    $response->assertRedirect(route('login'));
});

it('forbids regular users from managing concerts', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('admin.concerts.index'));

    $response->assertForbidden();
});

it('renders concert create and edit forms for admins', function () {
    $admin = User::factory()->admin()->create();
    $concert = Concert::factory()->create();

    $this->actingAs($admin)
        ->get(route('admin.concerts.create'))
        ->assertOk()
        ->assertSee('name="slug"', false);

    $this->get(route('admin.concerts.edit', $concert))
        ->assertOk()
        ->assertSee('name="regular_price"', false);
});

it('allows admins to create concerts for the booking form', function () {
    $admin = User::factory()->admin()->create();

    $response = $this->actingAs($admin)->post(route('admin.concerts.store'), [
        'slug' => 'festival-baru',
        'title' => 'Festival Baru',
        'event_date' => '12 Agustus 2027',
        'venue' => 'Jakarta',
        'regular_price' => 250000,
        'vip_price' => 500000,
        'is_active' => 1,
    ]);

    $response->assertRedirect(route('admin.concerts.index'));
    $this->assertDatabaseHas('concerts', [
        'slug' => 'festival-baru',
        'title' => 'Festival Baru',
        'regular_price' => 250000,
        'vip_price' => 500000,
        'is_active' => true,
    ]);
});

it('rejects invalid concert prices', function () {
    $admin = User::factory()->admin()->create();

    $response = $this->actingAs($admin)->from(route('admin.concerts.create'))
        ->post(route('admin.concerts.store'), [
            'slug' => 'festival-baru',
            'title' => 'Festival Baru',
            'event_date' => '12 Agustus 2027',
            'venue' => 'Jakarta',
            'regular_price' => 0,
            'vip_price' => 500000,
            'is_active' => 1,
        ]);

    $response->assertRedirect(route('admin.concerts.create'));
    $response->assertSessionHasErrors('regular_price');
    $this->assertDatabaseCount('concerts', 0);
});

it('publishes concert edits to the live booking feed and deletes concerts', function () {
    $admin = User::factory()->admin()->create();
    $concert = Concert::factory()->create([
        'slug' => 'festival-lama',
        'title' => 'Festival Lama',
        'regular_price' => 300000,
    ]);

    $response = $this->actingAs($admin)->put(route('admin.concerts.update', $concert), [
        'slug' => 'festival-baru',
        'title' => 'Festival Baru',
        'event_date' => '12 Agustus 2027',
        'venue' => 'Jakarta',
        'regular_price' => 350000,
        'vip_price' => 550000,
        'is_active' => 1,
    ]);

    $response->assertRedirect(route('admin.concerts.index'));
    $this->getJson(route('concerts.live'))
        ->assertOk()
        ->assertJsonPath('0.slug', 'festival-baru')
        ->assertJsonPath('0.regular_price', 350000);

    $deleteResponse = $this->delete(route('admin.concerts.destroy', $concert->fresh()));

    $deleteResponse->assertRedirect(route('admin.concerts.index'));
    $this->assertDatabaseMissing('concerts', ['id' => $concert->id]);
});
