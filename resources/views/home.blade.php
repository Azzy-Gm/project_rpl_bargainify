@extends('layouts.app')
@section('title', 'Beranda - Bargainify')
@section('content')
<section class="page-heading">
    <div><p class="eyebrow">TEMUKAN BARANG KEDUA YANG BERHARGA</p><h1>Rekomendasi</h1></div>
    <div class="heading-actions">
        <a class="primary-btn" href="{{ route('product.create') }}">+ Tambah Produk</a>
    </div>
</section>
@if(session('success'))<div class="success">{{ session('success') }}</div>@endif
<div class="product-grid">
    @forelse($products as $product)
        @include('partials.product-card', ['product' => $product])
    @empty
        <div class="empty-state">Belum ada produk.</div>
    @endforelse
</div>
@endsection
@push('styles')<link rel="stylesheet" href="{{ asset('css/home.css') }}">@endpush
