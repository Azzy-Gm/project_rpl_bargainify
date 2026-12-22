@extends('layouts.app')
@section('title', 'Pembayaran')
@section('content')
<div class="payment-page">
    <div class="payment-intro"><p class="eyebrow">LANGKAH TERAKHIR</p><h1>Pembayaran</h1><p>Lengkapi data dan pilih QRIS untuk menyelesaikan pembelian.</p></div>
    @if($errors->any())<div class="alert">{{ $errors->first() }}</div>@endif
    <form method="POST" action="{{ route('payment.store', $product['id']) }}" class="payment-form">
        @csrf
        <section class="payment-card">
            <div class="step-heading"><span>1</span><div><h2>Data Diri</h2><p>Informasi penerima pesanan</p></div></div>
            <label>Nama<input value="{{ session('user.name') }}" readonly></label>
            <label>Waktu Pengiriman<input type="date" name="delivery_date" min="{{ now()->addDay()->toDateString() }}" value="{{ old('delivery_date') }}" required></label>
            <label>Alamat lengkap<textarea name="address" rows="3" required>{{ old('address', session('user.address')) }}</textarea></label>
        </section>
        <section class="payment-card">
            <div class="step-heading"><span>2</span><div><h2>Ringkasan</h2><p>Detail produk dan harga kesepakatan</p></div></div>
            <div class="summary-product"><div class="summary-photo">@include('partials.product-image', ['product' => $product])</div><div><b>{{ $product['name'] }}</b><small>{{ $product['seller'] }}</small><strong>Rp {{ number_format($accepted['amount'], 0, ',', '.') }}</strong></div></div>
        </section>
        <section class="payment-card">
            <div class="step-heading"><span>3</span><div><h2>Pilih Pembayaran</h2><p>Metode pembayaran demo: QRIS</p></div></div>
            <input type="hidden" name="payment_method" value="qris">
            <div class="qris-grid">
                @foreach([1,2,3] as $number)
                    <label class="qris-option">
                        <input type="radio" name="qris_choice" value="{{ $number }}" @checked($number === 1) required>
                        <b>QRIS [Dummy] {{ $number }}</b>
                        <div class="qris-image">
                            {{-- GANTI FILE QRIS: letakkan foto Anda di public/images/qris/qris-{{ $number }}.png --}}
                            <img src="{{ asset('images/qris/qris-'.$number.'.png') }}" alt="QRIS {{ $number }}" data-qris-img>
                            <span>Foto QRIS {{ $number }} belum ditambahkan<br><small>public/images/qris/qris-{{ $number }}.png</small></span>
                        </div>
                    </label>
                @endforeach
            </div>
        </section>
        <button class="primary-btn buy-submit" type="submit">Beli</button>
    </form>
</div>
@endsection
@push('styles')<link rel="stylesheet" href="{{ asset('css/payment.css') }}">@endpush
@push('scripts')<script src="{{ asset('js/payment.js') }}"></script>@endpush
