<?php

use App\Mail\BookingConfirmation;
use App\Models\Booking;
use App\Models\Concert;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(LazilyRefreshDatabase::class);

beforeEach(function (): void {
    $this->travelTo(Carbon::parse('2027-01-01T12:00:00+07:00'));
});

it('lists only the authenticated user bookings', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $ownBooking = Booking::factory()->for($user)->create([
        'customer_name' => 'Pesanan Milik Saya',
        'event_slug' => 'pestapora',
        'editable_until' => Carbon::parse('2027-02-14T23:59:59+07:00')->setTimezone(config('app.timezone')),
    ]);
    Booking::factory()->for($otherUser)->create([
        'customer_name' => 'Pesanan Rahasia',
    ]);

    $this->actingAs($user)
        ->get(route('bookings.index'))
        ->assertOk()
        ->assertSeeText($ownBooking->customer_name)
        ->assertDontSeeText('Pesanan Rahasia');
});

it('allows the owner to open the booking edit form', function () {
    Concert::factory()->create(['slug' => 'pestapora']);
    $user = User::factory()->create();
    $booking = Booking::factory()->for($user)->create([
        'event_slug' => 'pestapora',
        'editable_until' => Carbon::parse('2027-02-14T23:59:59+07:00')->setTimezone(config('app.timezone')),
    ]);

    $this->actingAs($user)
        ->get(route('bookings.edit', $booking))
        ->assertOk()
        ->assertSee('name="name"', false)
        ->assertSee('name="event"', false)
        ->assertSee('name="ticket_type"', false)
        ->assertSee('name="quantity"', false);
});

it('updates the order, recalculates its total, and emails the revised details', function () {
    Mail::fake();
    Concert::factory()->create(['slug' => 'pestapora']);
    $user = User::factory()->create();
    $booking = Booking::factory()->for($user)->create([
        'event_slug' => 'pestapora',
        'event_title' => 'Pestapora 2027',
        'editable_until' => Carbon::parse('2027-02-14T23:59:59+07:00')->setTimezone(config('app.timezone')),
    ]);

    $response = $this->actingAs($user)->put(route('bookings.update', $booking), [
        'name' => 'Nama Baru',
        'email' => 'baru@example.com',
        'phone' => '081234567890',
        'event' => 'pestapora',
        'ticket_type' => 'vip',
        'quantity' => 3,
    ]);

    $response->assertRedirect(route('bookings.index'))
        ->assertSessionHas('status', 'Pesanan berhasil diperbarui dan ringkasan terbaru telah dikirim ke email.');

    $this->assertDatabaseHas('bookings', [
        'id' => $booking->id,
        'user_id' => $user->id,
        'customer_name' => 'Nama Baru',
        'customer_email' => 'baru@example.com',
        'ticket_type' => 'vip',
        'quantity' => 3,
        'unit_price' => 720000,
        'total_price' => 2160000,
    ]);

    Mail::assertSent(BookingConfirmation::class, function (BookingConfirmation $mail): bool {
        $mail->assertTo('baru@example.com');
        $mail->assertHasSubject('Pembaruan pesanan tiket — Pestapora 2027');

        return $mail->isUpdate && $mail->quantity === 3 && $mail->totalPrice === 2160000;
    });
});

it('does not expose or update another users booking', function () {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    $booking = Booking::factory()->for($owner)->create();

    $this->actingAs($otherUser)
        ->get(route('bookings.edit', $booking))
        ->assertNotFound();

    $this->actingAs($otherUser)
        ->put(route('bookings.update', $booking), [])
        ->assertNotFound();
});

it('locks booking edits after the configured deadline', function () {
    Mail::fake();
    $user = User::factory()->create();
    $booking = Booking::factory()->for($user)->create([
        'customer_name' => 'Nama Sebelum',
        'editable_until' => now()->subSecond(),
    ]);

    $this->actingAs($user)
        ->get(route('bookings.edit', $booking))
        ->assertRedirect(route('bookings.index'))
        ->assertSessionHas('status', 'Pesanan ini sudah tidak dapat diedit.');

    $this->actingAs($user)
        ->put(route('bookings.update', $booking), [
            'name' => 'Nama Sesudah',
            'email' => $booking->customer_email,
            'phone' => $booking->customer_phone,
            'event' => 'pestapora',
            'ticket_type' => 'regular',
            'quantity' => 1,
        ])
        ->assertRedirect(route('bookings.index'));

    $this->assertDatabaseHas('bookings', [
        'id' => $booking->id,
        'customer_name' => 'Nama Sebelum',
    ]);
    Mail::assertNothingSent();
});
