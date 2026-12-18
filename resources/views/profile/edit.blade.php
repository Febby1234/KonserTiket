@extends('layouts.app')

@section('title', 'Ubah profil — konser.in')

@section('content')
    <section class="management-card auth-card">
        <p class="eyebrow"><span class="eyebrow-dot"></span> AKUN SAYA</p>
        <h1>Ubah profil</h1>
        <p class="intro-copy">Kosongkan kata sandi jika tidak ingin menggantinya.</p>

        <form class="management-form" method="POST" action="{{ route('profile.update') }}">
            @csrf
            @method('PUT')
            <label class="field">
                <span>Nama lengkap</span>
                <input name="name" type="text" autocomplete="name" value="{{ old('name', $user->name) }}" required maxlength="100">
                @error('name')<span class="input-error">{{ $message }}</span>@enderror
            </label>
            <label class="field">
                <span>Email</span>
                <input name="email" type="email" autocomplete="email" value="{{ old('email', $user->email) }}" required maxlength="254">
                @error('email')<span class="input-error">{{ $message }}</span>@enderror
            </label>
            <label class="field">
                <span>Kata sandi baru</span>
                <input name="password" type="password" autocomplete="new-password" minlength="8">
                @error('password')<span class="input-error">{{ $message }}</span>@enderror
            </label>
            <label class="field">
                <span>Ulangi kata sandi baru</span>
                <input name="password_confirmation" type="password" autocomplete="new-password" minlength="8">
            </label>
            <div class="form-actions">
                <a class="secondary-button" href="{{ route('profile.show') }}">Batal</a>
                <button class="submit-button" type="submit">Simpan perubahan</button>
            </div>
        </form>
    </section>
@endsection
