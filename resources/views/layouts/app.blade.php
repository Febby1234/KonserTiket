<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#f6f7f3">
        <title>@yield('title', 'konser.in')</title>
        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif
    </head>
    <body>
        <header class="site-header">
            <a class="brand" href="{{ route('home') }}" aria-label="konser.in">
                <span class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18V5l12-2v13"></path><circle cx="6" cy="18" r="3"></circle><circle cx="18" cy="16" r="3"></circle></svg>
                </span>
                <span>konser<span class="brand-muted">.in</span></span>
            </a>
            <nav class="account-links" aria-label="Navigasi akun">
                <a href="{{ route('home') }}">Pemesanan</a>
                @auth
                    @if (auth()->user()->hasVerifiedEmail())
                        <a href="{{ route('bookings.index') }}">Pesanan saya</a>
                    @endif
                    <a href="{{ route('profile.show') }}">Profil</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit">Keluar</button>
                    </form>
                @else
                    <a href="{{ route('login') }}">Masuk</a>
                    <a href="{{ route('register') }}">Daftar</a>
                @endauth
            </nav>
        </header>

        <main class="page-shell management-shell">
            @if (session('status'))
                <div class="status-banner" role="status">{{ session('status') }}</div>
            @endif
            @yield('content')
        </main>

        <footer class="site-footer">
            <a class="brand footer-brand" href="{{ route('home') }}" aria-label="konser.in">
                <span class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18V5l12-2v13"></path><circle cx="6" cy="18" r="3"></circle><circle cx="18" cy="16" r="3"></circle></svg>
                </span>
                <span>konser<span class="brand-muted">.in</span></span>
            </a>
            <span class="footer-copy">Musik bagus, kenangan seru. © 2026 konser.in</span>
        </footer>
    </body>
</html>
