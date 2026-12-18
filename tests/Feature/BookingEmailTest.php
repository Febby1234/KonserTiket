<?php

use App\Mail\BookingConfirmation;
use App\Models\Booking;
use App\Models\Concert;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;

uses(LazilyRefreshDatabase::class);

it('sends the customer a confirmation with the server-calculated order total', function () {
    $this->travelTo(Carbon::parse('2027-01-01T12:00:00+07:00'));
    Mail::fake();
    Concert::factory()->create(['slug' => 'pestapora']);
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('bookings.store'), [
        'name' => 'Febby Putri',
        'email' => 'febby@example.com',
        'phone' => '081234567890',
        'event' => 'pestapora',
        'ticket_type' => 'regular',
        'quantity' => 2,
        'total' => 1,
    ]);

    $response
        ->assertRedirect(route('home'))
        ->assertSessionHas('booking_confirmation.email', 'febby@example.com')
        ->assertSessionHas('booking_confirmation.totalPrice', '900.000')
        ->assertSessionHas('booking_confirmation.emailSent', true);

    $this->assertDatabaseHas('bookings', [
        'customer_name' => 'Febby Putri',
        'customer_email' => 'febby@example.com',
        'customer_phone' => '081234567890',
        'event_slug' => 'pestapora',
        'event_title' => 'Pestapora 2027',
        'ticket_type' => 'regular',
        'quantity' => 2,
        'unit_price' => 450000,
        'total_price' => 900000,
    ]);

    Mail::assertSent(BookingConfirmation::class, function (BookingConfirmation $mail): bool {
        $mail->assertTo('febby@example.com');
        $mail->assertHasSubject('Konfirmasi pesanan tiket — Pestapora 2027');
        $mail->assertSeeInHtml('Pestapora 2027');
        $mail->assertSeeInHtml('kamu telah memesan tiket');
        $mail->assertSeeInHtml('Rp900.000');
        $mail->assertSeeInHtml('belum ada pembayaran');

        return $mail->customerName === 'Febby Putri'
            && $mail->quantity === 2
            && $mail->totalPrice === 900000;
    });
});

it('keeps the booking and clearly reports when the mail provider rejects delivery', function () {
    $this->travelTo(Carbon::parse('2027-01-01T12:00:00+07:00'));
    Concert::factory()->create(['slug' => 'pestapora']);
    Booking::factory()->create();
    $user = User::factory()->create();

    Mail::expects('to')
        ->with('febby@example.com')
        ->andThrow(new TransportException('SMTP account disabled.'));

    Log::shouldReceive('warning')
        ->once()
        ->withArgs(function (string $message, array $context): bool {
            return $message === 'Booking confirmation email delivery failed.'
                && is_numeric($context['booking_id'] ?? null)
                && $context['exception'] instanceof TransportException;
        });

    $response = $this->actingAs($user)->post(route('bookings.store'), [
        'name' => 'Febby Putri',
        'email' => 'febby@example.com',
        'phone' => '081234567890',
        'event' => 'pestapora',
        'ticket_type' => 'regular',
        'quantity' => 1,
    ]);

    $response
        ->assertRedirect(route('home'))
        ->assertSessionHas('booking_confirmation.emailSent', false)
        ->assertSessionHas('booking_confirmation.totalPrice', '450.000');

    $this->actingAs($user)->get(route('home'))
        ->assertOk()
        ->assertSeeText('Permintaan pesanan tersimpan')
        ->assertSeeText('email konfirmasi gagal dikirim');

    $this->assertDatabaseHas('bookings', [
        'customer_email' => 'febby@example.com',
        'total_price' => 450000,
    ]);
});

it('rejects invalid concert selections without sending an email', function () {
    $this->travelTo(Carbon::parse('2027-01-01T12:00:00+07:00'));
    Mail::fake();
    $user = User::factory()->create();

    $response = $this->actingAs($user)->from(route('home'))->post(route('bookings.store'), [
        'name' => 'Febby Putri',
        'email' => 'febby@example.com',
        'phone' => '081234567890',
        'event' => 'unlisted-event',
        'ticket_type' => 'regular',
        'quantity' => 2,
    ]);

    $response
        ->assertRedirect(route('home'))
        ->assertSessionHasErrors('event');

    $this->assertDatabaseEmpty('bookings');

    Mail::assertNothingSent();
});
