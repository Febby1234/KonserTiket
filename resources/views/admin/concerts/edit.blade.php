@extends('layouts.app')

@section('title', 'Ubah konser — konser.in')

@section('content')
    <section class="management-card auth-card">
        <p class="eyebrow"><span class="eyebrow-dot"></span> PANEL ADMIN</p>
        <h1>Ubah konser</h1>
        @include('admin.concerts.form', ['concert' => $concert])
    </section>
@endsection
