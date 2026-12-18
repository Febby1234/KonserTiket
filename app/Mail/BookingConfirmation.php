<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BookingConfirmation extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public int $bookingId,
        public string $customerName,
        public string $eventTitle,
        public string $eventDate,
        public string $venue,
        public string $ticketType,
        public int $quantity,
        public int $unitPrice,
        public int $totalPrice,
        public bool $isUpdate = false,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: ($this->isUpdate ? 'Pembaruan pesanan tiket' : 'Konfirmasi pesanan tiket').' — '.$this->eventTitle,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.booking-confirmation',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
