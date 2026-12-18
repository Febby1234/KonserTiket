@extends('layouts.app')
@section('title', 'Verifikasi email — konser.in')
@section('content')
    <section class="management-card auth-card">
        <p class="eyebrow"><span class="eyebrow-dot"></span> VERIFIKASI AKUN</p>
        <h1>Verifikasi emailmu</h1>
        <p class="intro-copy">Kami mengirim tautan verifikasi ke {{ session('verification_email', $email) ?: 'alamat email yang kamu daftarkan' }}. Verifikasi sebelum memesan tiket.</p>
        <form class="management-form" method="POST" action="{{ route('verification.send') }}">
            @csrf
            <label class="field">
                <span>Email</span>
                <input name="email" type="email" value="{{ old('email', session('verification_email', $email)) }}" required maxlength="254">
            </label>
            <button class="submit-button" type="submit">Kirim ulang tautan verifikasi</button>
        </form>
        <p class="management-footnote"><a href="{{ route('login') }}">Kembali ke masuk</a></p>
    </section>
@endsection
