@extends('layouts.app')

@section('title', 'Profil — konser.in')

@section('content')
    <section class="management-card">
        <div class="management-heading">
            <div>
                <p class="eyebrow"><span class="eyebrow-dot"></span> AKUN SAYA</p>
                <h1>Profil</h1>
                <p class="intro-copy">Kelola data akunmu.</p>
            </div>
            <a class="secondary-button" href="{{ route('profile.edit') }}">Ubah profil</a>
        </div>

        <dl class="profile-details">
            <div><dt>Nama</dt><dd>{{ $user->name }}</dd></div>
            <div><dt>Email</dt><dd>{{ $user->email }}</dd></div>
        </dl>

        <div class="danger-zone">
            <h2>Hapus akun</h2>
            <p class="intro-copy">Akun dan semua pesanan demo terkait akan dihapus permanen. Masukkan kata sandi untuk mengonfirmasi.</p>
            <form class="management-form" method="POST" action="{{ route('profile.destroy') }}">
                @csrf
                @method('DELETE')
                <label class="field">
                    <span>Kata sandi saat ini</span>
                    <input name="password" type="password" autocomplete="current-password" required>
                    @error('password')<span class="input-error">{{ $message }}</span>@enderror
                </label>
                <button class="danger-button" type="submit">Hapus akun saya</button>
            </form>
        </div>
    </section>
@endsection
