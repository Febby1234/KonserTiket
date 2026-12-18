@extends('layouts.app')

@section('title', 'Tambah konser — konser.in')

@section('content')
    <section class="management-card auth-card">
        <p class="eyebrow"><span class="eyebrow-dot"></span> PANEL ADMIN</p>
        <h1>Tambah konser</h1>
        @include('admin.concerts.form')
    </section>
@endsection
