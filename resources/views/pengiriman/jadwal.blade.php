@extends('layouts.app')
@section('title', 'Jadwal Pengiriman')
@section('content')
<div class="shipping-page narrow-page">
    <p class="eyebrow">AREA PENJUAL</p><h1>Jadwal Pengiriman</h1>
    <div class="shipping-info-card">
        <h2>Data Produk</h2>
        <div class="shipping-product"><div class="summary-photo">@include('partials.product-image', ['product' => $product])</div><div><b>{{ $product['name'] }}</b><small>{{ $product['seller'] }}</small><strong>Rp {{ number_format($order['price'], 0, ',', '.') }}</strong></div></div>
    </div>
    <div class="shipping-info-card">
        <h2>Data Pembeli</h2>
        <dl><dt>Nama</dt><dd>{{ $order['buyer']['name'] }}</dd><dt>No. Telepon</dt><dd>{{ $order['buyer']['phone'] }}</dd><dt>Alamat</dt><dd>{{ $order['address'] }}</dd></dl>
    </div>
    <div class="shipping-info-card">
        <h2>Jadwal Pengiriman</h2>
        <p class="schedule-date">▣ {{ \Illuminate\Support\Carbon::parse($order['delivery_date'])->translatedFormat('d F Y') }}</p>
        <a class="primary-btn block-btn" href="{{ route('shipping.tracking', $product['id']) }}">Lihat Tracking</a>
    </div>
</div>
@endsection
@push('styles')<link rel="stylesheet" href="{{ asset('css/shipping.css') }}">@endpush
