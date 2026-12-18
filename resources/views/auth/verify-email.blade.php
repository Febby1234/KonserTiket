@extends('layouts.app')

@section('title', 'Verifikasi email — konser.in')

@section('content')
    <section class="management-card auth-card">
        <p class="eyebrow"><span class="eyebrow-dot"></span> VERIFIKASI AKUN</p>
        <h1>Verifikasi emailmu</h1>
        <p class="intro-copy">
            Kami mengirim tautan verifikasi ke {{ auth()->user()->email }}. Verifikasi alamat email sebelum melanjutkan ke pemesanan.
        </p>
        <form class="management-form" method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button class="submit-button" type="submit">Kirim ulang tautan verifikasi</button>
        </form>
        <form class="management-form" method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="secondary-button" type="submit">Keluar</button>
        </form>
    </section>
@endsection
