@extends('layouts.app')

@section('title', 'Home')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/home.css') }}">
@endpush

@section('content')
    <h1 class="judul-bagian">{{ request('q') ? 'Hasil pencarian: ' . request('q') : 'Rekomendasi' }}</h1>

    <div class="grid-produk">
        @forelse ($daftarProduk as $produk)
            @include('home.partials.product-card', ['produk' => $produk])
        @empty
            <p class="kosong">Produk tidak ditemukan.</p>
        @endforelse
    </div>
@endsection
