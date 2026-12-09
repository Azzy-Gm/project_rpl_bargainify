@extends('layouts.auth')

@section('title', 'Register')

@section('content')
    <h1>Buat Akun</h1>

    <form method="POST" action="{{ route('register') }}">
        @csrf

        <label for="name">Nama</label>
        <input type="text" id="name" name="name" value="{{ old('name') }}" required autofocus>
        @error('name') <p class="error">{{ $message }}</p> @enderror

        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="{{ old('email') }}" required>
        @error('email') <p class="error">{{ $message }}</p> @enderror

        <label for="password">Password (minimal 8 karakter)</label>
        <input type="password" id="password" name="password" minlength="8" required>
        @error('password') <p class="error">{{ $message }}</p> @enderror

        <label for="password_confirmation">Confirm Password</label>
        <input type="password" id="password_confirmation" name="password_confirmation" minlength="8" required>

        <button type="submit" class="btn btn-utama btn-penuh">Daftar</button>
    </form>

    <p class="pindah">Sudah punya akun? <a href="{{ route('login') }}">Login</a></p>
@endsection
