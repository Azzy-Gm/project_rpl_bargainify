@extends('layouts.app')
@section('title', 'Registrasi - BukanMarket')
@section('auth-content')
<div class="auth-page">
    <form class="auth-card" method="POST" action="{{ route('register.store') }}">
        @csrf
        <div class="brand auth-brand">Bukan<span>Market</span></div>
        <p class="eyebrow">MARKETPLACE BARANG BEKAS</p>
        <h1>Buat akun baru</h1>
        <p class="muted">Semua data akun demo disimpan sementara di session.</p>
        @if(session('success'))<div class="success">{{ session('success') }}</div>@endif
        @if($errors->any())<div class="alert">{{ $errors->first() }}</div>@endif
        <label>Nama<input name="name" value="{{ old('name') }}" autocomplete="name" required></label>
        <label>Email<input type="email" name="email" value="{{ old('email') }}" autocomplete="email" required></label>
        <label>Password<input type="password" name="password" minlength="6" autocomplete="new-password" required></label>
        <label>No. Telepon<input name="phone" value="{{ old('phone') }}" inputmode="tel" pattern="[0-9+() -]{8,20}" placeholder="08xxxxxxxxxx" required></label>
        <button class="primary-btn" type="submit">Daftar</button>
        <p class="auth-switch">Sudah punya akun? <a href="{{ route('login') }}">Login</a></p>
    </form>
</div>
@endsection
@push('styles')<link rel="stylesheet" href="{{ asset('css/auth.css') }}">@endpush
