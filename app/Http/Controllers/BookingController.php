<?php

namespace App\Http\Controllers;

use App\Mail\BookingConfirmation;
use App\Models\Booking;
use App\Models\Concert;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class BookingController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:254'],
            'phone' => ['required', 'regex:/^\+?[0-9]{8,15}$/', 'max:16'],
            'event' => ['required', Rule::exists('concerts', 'slug')->where('is_active', true)],
            'ticket_type' => ['required', Rule::in(['regular', 'vip'])],
            'quantity' => ['required', 'integer', 'between:1,5'],
        ]);

        $concert = Concert::query()
            ->where('slug', $validated['event'])
            ->where('is_active', true)
            ->firstOrFail();
        $ticketType = $validated['ticket_type'];
        $unitPrice = $ticketType === 'vip' ? $concert->vip_price : $concert->regular_price;
        $totalPrice = $unitPrice * $validated['quantity'];
        $ticketLabel = $ticketType === 'vip' ? 'VIP' : 'Reguler';

        $booking = Booking::create([
            'customer_name' => $validated['name'],
            'customer_email' => $validated['email'],
            'customer_phone' => $validated['phone'],
            'event_slug' => $validated['event'],
            'event_title' => $concert->title,
            'event_date' => $concert->event_date,
            'venue' => $concert->venue,
            'ticket_type' => $ticketType,
            'quantity' => $validated['quantity'],
            'unit_price' => $unitPrice,
            'total_price' => $totalPrice,
        ]);

        $emailSent = true;

        try {
            Mail::to($booking->customer_email)->send(new BookingConfirmation(
                customerName: $booking->customer_name,
                eventTitle: $booking->event_title,
                eventDate: $booking->event_date,
                venue: $booking->venue,
                ticketType: $ticketLabel,
                quantity: $booking->quantity,
                unitPrice: $booking->unit_price,
                totalPrice: $booking->total_price,
            ));
        } catch (TransportExceptionInterface $exception) {
            $emailSent = false;

            Log::warning('Booking confirmation email delivery failed.', [
                'booking_id' => $booking->id,
                'exception' => $exception,
            ]);
        }

        return to_route('home')->with('booking_confirmation', [
            'customerName' => $booking->customer_name,
            'email' => $booking->customer_email,
            'eventTitle' => $booking->event_title,
            'quantity' => $booking->quantity,
            'ticketType' => $ticketLabel,
            'totalPrice' => number_format($booking->total_price, 0, ',', '.'),
            'emailSent' => $emailSent,
        ]);
    }
}
