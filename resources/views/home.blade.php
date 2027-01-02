@extends('layouts.app')
@section('title', ($isSearching ? 'Hasil Pencarian - ' : 'Beranda - ') . 'Bargainify')
@section('content')
<section class="page-heading">
    <div>
        @if($isSearching)
            <p class="eyebrow">PENCARIAN PRODUK &middot; {{ $products->count() }} PRODUK DITEMUKAN</p>
            <h1>Hasil Pencarian untuk "{{ $keyword }}"</h1>
        @else
            <p class="eyebrow">TEMUKAN BARANG KEDUA YANG BERHARGA</p>
            <h1>Rekomendasi</h1>
        @endif
    </div>
    <div class="heading-actions" style="display:flex;gap:10px;flex-wrap:wrap">
        @if($isSearching)
            <a class="outline-btn" href="{{ route('home') }}">Kembali ke Rekomendasi</a>
        @endif
        <a class="primary-btn" href="{{ route('product.create') }}">+ Tambah Produk</a>
    </div>
</section>

@if(session('success'))<div class="success">{{ session('success') }}</div>@endif
@if(session('error'))<div class="alert">{{ session('error') }}</div>@endif
@if($searchError)<div class="alert">{{ $searchError }}</div>@endif

@if($isSearching && $products->isEmpty())
    <div class="empty-state" style="display:flex;flex-direction:column;align-items:center;gap:14px">
        <p style="margin:0">Produk yang Anda cari tidak ditemukan / tidak ada.</p>
        <a class="primary-btn" href="{{ route('home') }}">Kembali ke Rekomendasi</a>
    </div>
@else
    <div class="product-grid">
        @forelse($products as $product)
            @include('partials.product-card', ['product' => $product])
        @empty
            <div class="empty-state">Belum ada produk.</div>
        @endforelse
    </div>
@endif
@endsection
@push('styles')<link rel="stylesheet" href="{{ asset('css/home.css') }}">@endpush
