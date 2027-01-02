@extends('layouts.app')
@section('title', $product->nama . ' - Bargainify')
@section('content')
<div class="detail-grid">
    <section class="gallery-column">
        @php
            $images = $product->images->sortBy('urutan');
            $mainPhoto = $images->first()?->url_foto;
        @endphp
        <div class="hero-photo">
            @if($mainPhoto)
                <img class="product-image" src="{{ asset($mainPhoto) }}" alt="{{ $product->nama }}">
            @else
                <span>Belum ada foto</span>
            @endif
        </div>
        @if($images->count() > 1)
            <div class="thumb-row">
                @foreach($images as $img)
                    <div>
                        <img class="product-image" src="{{ asset($img->url_foto) }}" alt="{{ $product->nama }}">
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    <section class="detail-panel">
        <a class="back-link" href="{{ $isOwner ? route('profile') : route('home') }}">
            ← Kembali ke {{ $isOwner ? 'Profil' : 'Beranda' }}
        </a>

        @if(session('success'))<div class="success">{{ session('success') }}</div>@endif
        @if(session('error'))<div class="alert">{{ session('error') }}</div>@endif

        <p class="eyebrow">{{ strtoupper($product->kategori) }} &middot; {{ strtoupper($product->sts_prod) }}</p>
        <h1>{{ $product->nama }}</h1>
        <div class="price-large">Rp {{ number_format((float) $product->harga, 0, ',', '.') }}</div>
        <p class="location-line">
            ⌖ {{ $product->seller?->alamat ?? '-' }} &middot; Kondisi: {{ $product->kondisi }} &middot; Nego: {{ $product->opsi_nego ? 'Ya' : 'Tidak' }}
        </p>

        <h3>Deskripsi</h3>
        <p class="description">{{ $product->deskripsi }}</p>

        <div class="seller-card">
            <span class="avatar">{{ strtoupper(mb_substr($product->seller?->nama ?? 'S', 0, 1)) }}</span>
            <div>
                <b>{{ $product->seller?->nama ?? 'Penjual' }}</b>
                <small>{{ $product->seller?->alamat ?? '-' }}</small>
            </div>
        </div>

        @if($isOwner)
            @if($product->sts_prod !== 'sold')
                <div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:20px">
                    <a class="primary-btn" href="{{ route('product.edit', $product->prod_id) }}">Edit Produk</a>
                    <form method="POST" action="{{ route('product.destroy', $product->prod_id) }}" onsubmit="return confirm('Yakin ingin menghapus produk ini?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="danger-btn">Hapus Produk</button>
                    </form>
                </div>
            @else
                <div class="success">Produk ini sudah terjual (Sold Out).</div>
            @endif

            <div class="bid-management">
                <h3>Daftar Tawaran</h3>
                @forelse($product->bids->sortByDesc('bid_id') as $bid)
                    <div class="bid-row">
                        <div>
                            <b>{{ $bid->buyer?->nama ?? 'Buyer' }}</b>
                            <small>
                                Rp {{ number_format((float) $bid->nominal, 0, ',', '.') }} &middot; {{ ucfirst($bid->sts_bid) }}
                            </small>
                        </div>
                    </div>
                @empty
                    <p class="muted">Belum ada tawaran masuk untuk produk ini.</p>
                @endforelse
            </div>
        @else
            @if($product->sts_prod === 'sold')
                <div class="alert">Produk ini sudah terjual (Sold Out).</div>
            @elseif($product->sts_prod === 'active')
                <a class="primary-btn block-btn" href="{{ route('product.bid', $product->prod_id) }}">
                    {{ $product->opsi_nego ? 'Beli / Ajukan Tawaran' : 'Beli Produk' }}
                </a>
            @else
                <div class="alert">Produk ini sedang menunggu moderasi dan belum tersedia untuk dibeli.</div>
            @endif
        @endif
    </section>
</div>
@endsection
@push('styles')<link rel="stylesheet" href="{{ asset('css/product.css') }}">@endpush
