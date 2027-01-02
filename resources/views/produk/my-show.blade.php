@extends('layouts.app')
@section('title', $product->nama . ' - Produk Saya')
@section('content')
<div class="detail-grid">
    <section class="gallery-column">
        @php
            $thumb = $product->images->sortBy('urutan')->first()?->url_foto;
        @endphp
        <div class="hero-photo">
            @if($thumb)
                <img class="product-image" src="{{ asset($thumb) }}" alt="{{ $product->nama }}">
            @else
                <span>Foto Produk</span>
            @endif
        </div>
    </section>
    <section class="detail-panel">
        <a class="back-link" href="{{ route('profile') }}">← Kembali ke Profil</a>
        @if(session('success'))<div class="success">{{ session('success') }}</div>@endif
        <p class="eyebrow">PRODUK SAYA &middot; {{ strtoupper($product->sts_prod) }}</p>
        <h1>{{ $product->nama }}</h1>
        <div class="price-large">Rp {{ number_format((float) $product->harga, 0, ',', '.') }}</div>
        <p class="location-line">Kategori: {{ $product->kategori }} &middot; Kondisi: {{ $product->kondisi }} &middot; Nego: {{ $product->opsi_nego ? 'Ya' : 'Tidak' }}</p>
        <h3>Deskripsi</h3>
        <p class="description">{{ $product->deskripsi }}</p>

        <div class="profile-actions" style="justify-content:flex-start;margin-top:24px;display:flex;gap:10px;flex-wrap:wrap">
            <a class="outline-btn" href="{{ route('product.bids', $product->prod_id) }}">Lihat Penawaran Masuk</a>
            <a class="primary-btn" href="{{ route('product.edit', $product->prod_id) }}">Edit Produk</a>
            <form method="POST" action="{{ route('product.destroy', $product->prod_id) }}" onsubmit="return confirm('Yakin ingin menghapus produk ini?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="danger-btn">Hapus Produk</button>
            </form>
        </div>
    </section>
</div>
@endsection
@push('styles')<link rel="stylesheet" href="{{ asset('css/product.css') }}">@endpush
