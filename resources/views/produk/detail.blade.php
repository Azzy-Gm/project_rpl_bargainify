@extends('layouts.app')
@section('title', $product['name'])
@section('content')
<div class="detail-grid">
    <section class="gallery-column">
        <div class="hero-photo">@include('partials.product-image', ['product' => $product])</div>
        <div class="thumb-row"><div>{{ $product['category'] ?? '-' }}</div><div>{{ $product['condition'] ?? '-' }}</div></div>
    </section>
    <section class="detail-panel">
        @if(session('success'))<div class="success">{{ session('success') }}</div>@endif
        <p class="eyebrow">BARANG BEKAS PILIHAN</p>
        <h1>{{ $product['name'] }}</h1>
        <div class="price-large">Rp {{ number_format($product['price'], 0, ',', '.') }}</div>
        <p class="location-line">⌖ {{ $product['location'] }}</p>
        <h3>Deskripsi</h3><p class="description">{{ $product['description'] }}</p>
        <div class="seller-card"><span class="avatar">{{ strtoupper(mb_substr($product['seller'] ?? 'S', 0, 1)) }}</span><div><b>{{ $product['seller'] }}</b><small>Penjual</small></div></div>

        @php
            $hasOrder = session()->has('order_' . $product['id']);
            $received = session('received_' . $product['id']);
            $activeBid = collect($bids)->whereIn('status', ['pending', 'accepted'])->sortBy(fn ($b) => $b['status'] === 'accepted' ? 0 : 1)->first();
        @endphp
        @if($role === 'buyer' && $hasOrder)
            <div class="success">{{ $received ? 'Pesanan sudah Anda terima.' : 'Anda sudah memesan produk ini.' }}</div>
            <a class="primary-btn block-btn" href="{{ route('shipping.tracking', $product['id']) }}">Lihat Tracking</a>
            @unless($received) @include('partials.cancel-order', ['id' => $product['id']]) @endunless
        @elseif($product['sold'])
            <div class="alert">Produk ini sudah Sold Out.</div>
        @elseif($role === 'seller')
            <div class="bid-management">
                <h3>Penawaran Masuk</h3>
                @forelse($bids as $bid)
                    <div class="bid-row">
                        <div><b>{{ $bid['buyer'] }}</b><small>Rp {{ number_format($bid['amount'], 0, ',', '.') }} · {{ $bid['status'] === 'cancelled' ? 'Dibatalkan' : ucfirst($bid['status']) }}</small></div>
                        @if($bid['status'] === 'pending')
                            <div class="bid-actions">
                                <form method="POST" action="{{ route('bid.decide', $bid['id']) }}">@csrf<input type="hidden" name="decision" value="accept"><button class="mini-accept">Terima</button></form>
                                <form method="POST" action="{{ route('bid.decide', $bid['id']) }}">@csrf<input type="hidden" name="decision" value="reject"><button class="mini-reject">Tolak</button></form>
                            </div>
                        @endif
                    </div>
                @empty
                    <p class="muted">Belum ada penawaran untuk produk ini.</p>
                @endforelse
            </div>
        @elseif($activeBid)
            <div class="success">Penawaran Rp {{ number_format($activeBid['amount'], 0, ',', '.') }}: {{ $activeBid['status'] === 'accepted' ? 'diterima seller.' : 'menunggu persetujuan seller.' }}</div>
            @if($activeBid['status'] === 'accepted')
                <a class="primary-btn block-btn" href="{{ route('payment', $product['id']) }}">Lanjut Bayar</a>
            @endif
            @include('partials.cancel-order', ['id' => $product['id']])
        @else
            <a class="primary-btn block-btn" href="{{ route('product.bid', $product['id']) }}">Beli Produk</a>
        @endif
    </section>
</div>
@endsection
@push('styles')<link rel="stylesheet" href="{{ asset('css/product.css') }}">@endpush
