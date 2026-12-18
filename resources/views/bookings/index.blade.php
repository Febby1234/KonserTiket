@extends('layouts.app')

@section('title', 'Pesanan saya — konser.in')

@section('content')
    <section class="management-card">
        <div class="management-heading">
            <div>
                <p class="eyebrow"><span class="eyebrow-dot"></span> AKUN SAYA</p>
                <h1>Pesanan saya</h1>
                <p class="intro-copy">Lihat pesananmu dan ubah detailnya sebelum batas waktu konser.</p>
            </div>
            <a class="secondary-button" href="{{ route('home') }}">Pesan tiket</a>
        </div>

        @if ($bookings->isEmpty())
            <p class="intro-copy">Kamu belum memiliki pesanan tiket.</p>
        @else
            @foreach ($bookings as $booking)
                <article>
                    <dl class="profile-details">
                        <div><dt>Konser</dt><dd>{{ $booking->event_title }}</dd></div>
                        <div><dt>Tanggal</dt><dd>{{ $booking->event_date }}</dd></div>
                        <div><dt>Pemesan</dt><dd>{{ $booking->customer_name }}</dd></div>
                        <div><dt>Tiket</dt><dd>{{ strtoupper($booking->ticket_type) }} · {{ $booking->quantity }} tiket</dd></div>
                        <div><dt>Total demo</dt><dd>Rp{{ number_format($booking->total_price, 0, ',', '.') }}</dd></div>
                        <div><dt>Email konfirmasi</dt><dd>{{ $booking->customer_email }}</dd></div>
                        @if ($booking->editable_until?->greaterThanOrEqualTo(now()))
                            <div>
                                <dt>Perubahan</dt>
                                <dd>
                                    <a class="secondary-button" href="{{ route('bookings.edit', $booking) }}">Ubah pesanan</a>
                                    <p class="field-hint">Bisa diubah sampai {{ $booking->editable_until->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB.</p>
                                </dd>
                            </div>
                        @else
                            <div><dt>Status perubahan</dt><dd>Batas perubahan telah lewat.</dd></div>
                        @endif
                    </dl>
                </article>
            @endforeach

            {{ $bookings->links() }}
        @endif
    </section>
@endsection
