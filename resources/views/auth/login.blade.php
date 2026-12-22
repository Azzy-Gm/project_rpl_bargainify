@extends('layouts.app')
@section('title', 'Login - BukanMarket')
@section('auth-content')
<div class="auth-page">
    <form class="auth-card" method="POST" action="{{ route('login.store') }}">
        @csrf
        <div class="brand auth-brand">Bukan<span>Market</span></div>
        <p class="eyebrow">MARKETPLACE BARANG BEKAS</p>
        <h1>Selamat datang kembali</h1>
        <p class="muted">Masuk ke akun demo untuk melanjutkan.</p>
        @if(session('success'))<div class="success">{{ session('success') }}</div>@endif
        @if(session('error'))<div class="alert">{{ session('error') }}</div>@endif
        @if($errors->any())<div class="alert">{{ $errors->first() }}</div>@endif
        <label>Email<input type="email" name="email" value="{{ old('email') }}" autocomplete="email" required></label>
        <label>Password<input type="password" name="password" autocomplete="current-password" required></label>
        <button class="primary-btn" type="submit">Login</button>
        <p class="auth-switch">Belum punya akun? <a href="{{ route('register') }}">Daftar sekarang</a></p>
    </form>
</div>
@endsection
@push('styles')<link rel="stylesheet" href="{{ asset('css/auth.css') }}">@endpush
