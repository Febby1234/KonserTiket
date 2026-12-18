@extends('layouts.app')
@section('title', 'Memverifikasi email — konser.in')
@section('content')
    <section class="management-card auth-card">
        <p class="eyebrow"><span class="eyebrow-dot"></span> VERIFIKASI AKUN</p>
        <h1>Memeriksa tautanmu</h1>
        <p class="intro-copy" id="supabase-callback-status" role="status" aria-live="polite">Sedang memverifikasi email dan menyiapkan akun…</p>
        <div id="supabase-auth-callback"
             data-supabase-url="{{ $supabaseUrl }}"
             data-supabase-key="{{ $supabaseKey }}"
             data-session-url="{{ route('supabase.session') }}"
             data-login-url="{{ route('login') }}"
             data-csrf="{{ csrf_token() }}"></div>
    </section>
@endsection
