@extends('layouts.app')

@section('title', 'Masuk — konser.in')

@section('content')
    <section class="management-card auth-card">
        <p class="eyebrow"><span class="eyebrow-dot"></span> AKUN KONSER.IN</p>
        <h1>Masuk</h1>
        <p class="intro-copy">Masuk untuk memesan tiket dan mengelola pesananmu.</p>

        @if ($errors->any())
            <div class="form-errors" role="alert">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if (session('supabase_pending_email'))
            <p class="management-footnote">Belum menerima email verifikasi? <a href="{{ route('verification.notice') }}">Kirim ulang tautan</a></p>
        @endif

        @include('auth.partials.google-sign-in')

        <form class="management-form" method="POST" action="{{ route('login.store') }}">
            @csrf
            <label class="field">
                <span>Email</span>
                <input name="email" type="email" autocomplete="email" value="{{ old('email') }}" required>
            </label>
            <label class="field">
                <span>Kata sandi</span>
                <input name="password" type="password" autocomplete="current-password" required>
            </label>
            <label class="remember-option">
                <input type="checkbox" name="remember" value="1">
                <span>Ingat saya</span>
            </label>
            <button class="submit-button" type="submit">Masuk</button>
        </form>
        <p class="management-footnote">Belum punya akun? <a href="{{ route('register') }}">Daftar</a></p>
    </section>
@endsection
