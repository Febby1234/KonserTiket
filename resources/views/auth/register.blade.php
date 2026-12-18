@extends('layouts.app')

@section('title', 'Buat akun — konser.in')

@section('content')
    <section class="management-card auth-card">
        <p class="eyebrow"><span class="eyebrow-dot"></span> AKUN KONSER.IN</p>
        <h1>Buat akun</h1>
        <p class="intro-copy">Buat akun, verifikasi email, lalu pesan tiket konser.</p>

        @include('auth.partials.google-sign-in')

        <form class="management-form" method="POST" action="{{ route('register.store') }}">
            @csrf
            <label class="field">
                <span>Nama lengkap</span>
                <input name="name" type="text" autocomplete="name" value="{{ old('name') }}" required maxlength="100">
                @error('name')<span class="input-error">{{ $message }}</span>@enderror
            </label>
            <label class="field">
                <span>Email</span>
                <input name="email" type="email" autocomplete="email" value="{{ old('email') }}" required maxlength="254">
                @error('email')<span class="input-error">{{ $message }}</span>@enderror
            </label>
            <label class="field">
                <span>Kata sandi</span>
                <input name="password" type="password" autocomplete="new-password" required minlength="8">
                @error('password')<span class="input-error">{{ $message }}</span>@enderror
            </label>
            <label class="field">
                <span>Ulangi kata sandi</span>
                <input name="password_confirmation" type="password" autocomplete="new-password" required minlength="8">
            </label>
            <button class="submit-button" type="submit">Daftar</button>
        </form>
        <p class="management-footnote">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p>
    </section>
@endsection
