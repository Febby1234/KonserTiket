@extends('layouts.app')

@section('title', 'Ubah pesanan — konser.in')

@section('content')
    <section class="management-card auth-card">
        <p class="eyebrow"><span class="eyebrow-dot"></span> PESANAN SAYA</p>
        <h1>Ubah pesanan</h1>
        <p class="intro-copy">Kamu dapat mengubah detail pesanan sampai 23:59 WIB pada tanggal konser.</p>

        <form class="management-form" method="POST" action="{{ route('bookings.update', $booking) }}">
            @csrf
            @method('PUT')
            <label class="field">
                <span>Nama lengkap</span>
                <input name="name" type="text" autocomplete="name" value="{{ old('name', $booking->customer_name) }}" required maxlength="100">
                @error('name')<span class="input-error">{{ $message }}</span>@enderror
            </label>
            <label class="field">
                <span>Email</span>
                <input name="email" type="email" autocomplete="email" value="{{ old('email', $booking->customer_email) }}" required maxlength="254">
                @error('email')<span class="input-error">{{ $message }}</span>@enderror
            </label>
            <label class="field">
                <span>Nomor telepon</span>
                <input name="phone" type="tel" autocomplete="tel" value="{{ old('phone', $booking->customer_phone) }}" pattern="\+?[0-9]{8,15}" required maxlength="16">
                @error('phone')<span class="input-error">{{ $message }}</span>@enderror
            </label>
            <label class="field">
                <span>Nama konser</span>
                <select name="event" required>
                    @foreach ($concerts as $slug => $concert)
                        <option value="{{ $slug }}" @selected(old('event', $booking->event_slug) === $slug)>{{ $concert['label'] }}</option>
                    @endforeach
                </select>
                @error('event')<span class="input-error">{{ $message }}</span>@enderror
            </label>
            <label class="field">
                <span>Kategori tiket</span>
                <select name="ticket_type" required>
                    <option value="regular" @selected(old('ticket_type', $booking->ticket_type) === 'regular')>Reguler</option>
                    <option value="vip" @selected(old('ticket_type', $booking->ticket_type) === 'vip')>VIP</option>
                </select>
                @error('ticket_type')<span class="input-error">{{ $message }}</span>@enderror
            </label>
            <label class="field">
                <span>Jumlah tiket (maksimal 5)</span>
                <input name="quantity" type="number" value="{{ old('quantity', $booking->quantity) }}" min="1" max="5" required>
                @error('quantity')<span class="input-error">{{ $message }}</span>@enderror
            </label>
            <p class="field-hint">Harga akan dihitung ulang berdasarkan konser dan kategori terbaru. Ringkasan perubahan dikirim ke email yang tercantum di atas.</p>
            <div class="form-actions">
                <a class="secondary-button" href="{{ route('bookings.index') }}">Batal</a>
                <button class="submit-button" type="submit">Simpan perubahan</button>
            </div>
        </form>
    </section>
@endsection
