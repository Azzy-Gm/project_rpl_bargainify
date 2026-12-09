@extends('layouts.auth')

@section('title', 'Login')

@section('content')
    <h1>Masuk</h1>

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus>
        @error('email') <p class="error">{{ $message }}</p> @enderror

        <label for="password">Password</label>
        <input type="password" id="password" name="password" required>
        @error('password') <p class="error">{{ $message }}</p> @enderror

        <button type="submit" class="btn btn-utama btn-penuh">Login</button>
    </form>

    <p class="pindah">Belum punya akun? <a href="{{ route('register') }}">Daftar</a></p>
@endsection
