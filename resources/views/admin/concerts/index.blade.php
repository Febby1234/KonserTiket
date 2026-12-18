@extends('layouts.app')

@section('title', 'Kelola konser — konser.in')

@section('content')
    <section class="management-card">
        <div class="management-heading">
            <div>
                <p class="eyebrow"><span class="eyebrow-dot"></span> PANEL ADMIN</p>
                <h1>Kelola konser</h1>
                <p class="intro-copy">Perubahan konser tersinkron otomatis ke form pemesanan.</p>
            </div>
            <a class="submit-button button-link" href="{{ route('admin.concerts.create') }}">Tambah konser</a>
        </div>

        @if ($concerts->isEmpty())
            <p class="empty-state">Belum ada konser. Tambahkan konser pertama untuk menampilkannya di form booking.</p>
        @else
            <div class="table-wrap">
                <table class="management-table">
                    <thead>
                        <tr>
                            <th>Konser</th>
                            <th>Tanggal & tempat</th>
                            <th>Harga</th>
                            <th>Status</th>
                            <th><span class="visually-hidden">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($concerts as $concert)
                            <tr>
                                <td><strong>{{ $concert->title }}</strong><span class="table-subtext">{{ $concert->slug }}</span></td>
                                <td>{{ $concert->event_date }}<span class="table-subtext">{{ $concert->venue }}</span></td>
                                <td>Reguler Rp{{ number_format($concert->regular_price, 0, ',', '.') }}<span class="table-subtext">VIP Rp{{ number_format($concert->vip_price, 0, ',', '.') }}</span></td>
                                <td><span class="status-pill {{ $concert->is_active ? 'is-active' : 'is-inactive' }}">{{ $concert->is_active ? 'Aktif' : 'Disembunyikan' }}</span></td>
                                <td class="table-actions">
                                    <a class="secondary-button" href="{{ route('admin.concerts.edit', $concert) }}">Edit</a>
                                    <form method="POST" action="{{ route('admin.concerts.destroy', $concert) }}" onsubmit="return confirm('Hapus konser ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="danger-button compact-button" type="submit">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $concerts->links() }}
        @endif
    </section>
@endsection
