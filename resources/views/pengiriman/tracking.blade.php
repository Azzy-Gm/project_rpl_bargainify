@extends('layouts.app')
@section('title', 'Tracking Pesanan')
@section('content')
<div class="tracking-page narrow-page">
    <div class="tracking-banner"><span>✓</span><div><p>Status Pesanan</p><h1>Pesanan sudah sampai</h1><small>Status simulasi untuk demo marketplace.</small></div></div>
    @if(session('success'))<div class="success">{{ session('success') }}</div>@endif
    <section class="tracking-card">
        <h2>Informasi Pengiriman</h2>
        <div class="courier-row"><div><small>Ekspedisi</small><b>[Dummy] Ekspedisi</b></div><div><small>Nomor Resi</small><b>[Dummy] RESI-000000</b></div></div>
        <div class="timeline">
            @foreach($timeline as $step)
                <div class="timeline-step"><i></i><div><b>{{ $step['title'] }}</b><small>{{ $step['date'] }}</small></div></div>
            @endforeach
        </div>
    </section>
    <section class="tracking-card">
        <h2>Alamat Pengiriman</h2>
        <div class="address-copy"><div><b>{{ $order['buyer']['name'] }}</b><p>{{ $order['buyer']['phone'] }}</p><p>{{ $order['address'] }}</p></div><button type="button" class="outline-btn" data-copy="{{ $order['buyer']['name'].' · '.$order['buyer']['phone'].' · '.$order['address'] }}">Salin</button></div>
    </section>
    <section class="tracking-card">
        <h2>Produk dan Toko</h2>
        <div class="shipping-product"><div class="summary-photo">@include('partials.product-image', ['product' => $product])</div><div><b>{{ $product['name'] }}</b><small>{{ $product['seller'] }}</small><strong>Rp {{ number_format($order['price'], 0, ',', '.') }}</strong></div></div>
    </section>
    @if(session('role') === 'buyer')
        @if(session('received_'.$product['id']))
            <div class="success">Pesanan telah Anda tandai diterima.</div>
        @else
            <form method="POST" action="{{ route('shipping.received', $product['id']) }}">@csrf<button class="primary-btn block-btn" type="submit">Pesanan Diterima</button></form>
            @include('partials.cancel-order', ['id' => $product['id']])
        @endif
    @endif
</div>
@endsection
@push('styles')<link rel="stylesheet" href="{{ asset('css/shipping.css') }}">@endpush
@push('scripts')<script src="{{ asset('js/tracking.js') }}"></script>@endpush
