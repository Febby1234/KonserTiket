<?php

use App\Mail\BookingConfirmation;
use App\Models\Booking;
use App\Models\Concert;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;

uses(LazilyRefreshDatabase::class);

it('sends the customer a confirmation with the server-calculated order total', function () {
    Mail::fake();

    Concert::factory()->create([
        'slug' => 'pestapora',
        'title' => 'Pestapora 2027',
        'event_date' => '13–14 Februari 2027',
        'venue' => 'Gambir Expo, Jakarta',
        'regular_price' => 450000,
        'vip_price' => 720000,
    ]);

    $response = $this->post(route('bookings.store'), [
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
        $mail->assertHasSubject('Konfirmasi permintaan tiket konser');
        $mail->assertSeeInHtml('Pestapora 2027');
        $mail->assertSeeInHtml('Rp900.000');

        return $mail->customerName === 'Febby Putri'
            && $mail->quantity === 2
            && $mail->totalPrice === 900000;
    });
});

it('keeps the booking and clearly reports when the mail provider rejects delivery', function () {
    Booking::factory()->create();

    Concert::factory()->create([
        'slug' => 'pestapora',
        'regular_price' => 450000,
    ]);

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

    $response = $this->post(route('bookings.store'), [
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

    $this->get(route('home'))
        ->assertOk()
        ->assertSeeText('Permintaan pesanan tersimpan')
        ->assertSeeText('email konfirmasi gagal dikirim');

    $this->assertDatabaseHas('bookings', [
        'customer_email' => 'febby@example.com',
        'total_price' => 450000,
    ]);
});

it('rejects invalid concert selections without sending an email', function () {
    Mail::fake();

    $response = $this->from(route('home'))->post(route('bookings.store'), [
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

it('rejects concerts that have been hidden from the booking form', function () {
    Mail::fake();

    Concert::factory()->create([
        'slug' => 'hidden-concert',
        'is_active' => false,
    ]);

    $response = $this->from(route('home'))->post(route('bookings.store'), [
        'name' => 'Febby Putri',
        'email' => 'febby@example.com',
        'phone' => '081234567890',
        'event' => 'hidden-concert',
        'ticket_type' => 'regular',
        'quantity' => 1,
    ]);

    $response
        ->assertRedirect(route('home'))
        ->assertSessionHasErrors('event');

    $this->assertDatabaseEmpty('bookings');
    Mail::assertNothingSent();
});
