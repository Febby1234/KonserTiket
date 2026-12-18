<?php

namespace App\Http\Controllers;

use App\Mail\BookingConfirmation;
use App\Models\Booking;
use App\Models\Concert;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;
use Illuminate\View\View;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class BookingController extends Controller
{
    public function index(Request $request): View
    {
        $bookings = $request->user()->bookings()->latest()->paginate(10);

        return view('bookings.index', ['bookings' => $bookings]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->bookingRules());
        $concert = $this->availableConcerts()[$validated['event']];
        $ticketLabel = $this->ticketLabel($validated['ticket_type']);
        $unitPrice = $concert['prices'][$validated['ticket_type']];
        $quantity = (int) $validated['quantity'];

        $booking = $request->user()->bookings()->create([
            'customer_name' => $validated['name'],
            'customer_email' => $validated['email'],
            'customer_phone' => $validated['phone'],
            'event_slug' => $validated['event'],
            'event_title' => $concert['title'],
            'event_date' => $concert['date'],
            'venue' => $concert['venue'],
            'ticket_type' => $validated['ticket_type'],
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'total_price' => $unitPrice * $quantity,
            'editable_until' => Carbon::parse($concert['editable_until'])->setTimezone(config('app.timezone')),
        ]);

        $emailSent = $this->sendConfirmation($booking);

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

    public function edit(Request $request, Booking $booking): View|RedirectResponse
    {
        $booking = $request->user()->bookings()->whereKey($booking->getKey())->firstOrFail();

        if ($this->isLocked($booking)) {
            return to_route('bookings.index')->with('status', 'Pesanan ini sudah tidak dapat diedit.');
        }

        return view('bookings.edit', [
            'booking' => $booking,
            'concerts' => $this->availableConcerts(),
        ]);
    }

    public function update(Request $request, Booking $booking): RedirectResponse
    {
        $booking = $request->user()->bookings()->whereKey($booking->getKey())->firstOrFail();

        if ($this->isLocked($booking)) {
            return to_route('bookings.index')->with('status', 'Pesanan ini sudah tidak dapat diedit.');
        }

        $validated = $request->validate($this->bookingRules());
        $concert = $this->availableConcerts()[$validated['event']];
        $quantity = (int) $validated['quantity'];
        $booking->update([
            'customer_name' => $validated['name'],
            'customer_email' => $validated['email'],
            'customer_phone' => $validated['phone'],
            'event_slug' => $validated['event'],
            'event_title' => $concert['title'],
            'event_date' => $concert['date'],
            'venue' => $concert['venue'],
            'ticket_type' => $validated['ticket_type'],
            'quantity' => $quantity,
            'unit_price' => $concert['prices'][$validated['ticket_type']],
            'total_price' => $concert['prices'][$validated['ticket_type']] * $quantity,
            'editable_until' => Carbon::parse($concert['editable_until'])->setTimezone(config('app.timezone')),
        ]);

        $emailSent = $this->sendConfirmation($booking, isUpdate: true);

        return to_route('bookings.index')->with(
            'status',
            $emailSent
                ? 'Pesanan berhasil diperbarui dan ringkasan terbaru telah dikirim ke email.'
                : 'Pesanan berhasil diperbarui, tetapi email konfirmasi gagal dikirim.',
        );
    }

    /**
     * @return array<string, array{label: string, title: string, date: string, editable_until: string, venue: string, prices: array{regular: int, vip: int}}>
     */
    private function availableConcerts(): array
    {
        return Concert::available()
            ->orderBy('editable_until')
            ->orderBy('slug')
            ->get()
            ->mapWithKeys(fn (Concert $concert): array => [
                $concert->slug => [
                    'label' => $concert->label,
                    'title' => $concert->title,
                    'date' => $concert->event_date,
                    'editable_until' => $concert->editable_until->toIso8601String(),
                    'venue' => $concert->venue,
                    'prices' => [
                        'regular' => $concert->regular_price,
                        'vip' => $concert->vip_price,
                    ],
                ],
            ])
            ->all();
    }

    /**
     * @return array<string, array<int, string|In>>
     */
    private function bookingRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:254'],
            'phone' => ['required', 'regex:/^\+?[0-9]{8,15}$/', 'max:16'],
            'event' => ['required', Rule::in(array_keys($this->availableConcerts()))],
            'ticket_type' => ['required', Rule::in(['regular', 'vip'])],
            'quantity' => ['required', 'integer', 'between:1,5'],
        ];
    }

    private function isLocked(Booking $booking): bool
    {
        return $booking->editable_until === null || now()->greaterThan($booking->editable_until);
    }

    private function sendConfirmation(Booking $booking, bool $isUpdate = false): bool
    {
        try {
            Mail::to($booking->customer_email)->send(new BookingConfirmation(
                bookingId: $booking->id,
                customerName: $booking->customer_name,
                eventTitle: $booking->event_title,
                eventDate: $booking->event_date,
                venue: $booking->venue,
                ticketType: $this->ticketLabel($booking->ticket_type),
                quantity: $booking->quantity,
                unitPrice: $booking->unit_price,
                totalPrice: $booking->total_price,
                isUpdate: $isUpdate,
            ));

            return true;
        } catch (TransportExceptionInterface $exception) {
            Log::warning($isUpdate
                ? 'Booking update email delivery failed.'
                : 'Booking confirmation email delivery failed.', [
                    'booking_id' => $booking->id,
                    'exception' => $exception,
                ]);

            return false;
        }
    }

    private function ticketLabel(string $ticketType): string
    {
        return $ticketType === 'vip' ? 'VIP' : 'Reguler';
    }
}
