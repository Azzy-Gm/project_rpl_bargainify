@extends('layouts.app')
@section('title', 'Tawar Harga')
@section('content')
<div class="form-panel narrow-page">
    <a class="back-link" href="{{ route('product.detail', $product['id']) }}">← Kembali ke produk</a>
    <p class="eyebrow">PENAWARAN HARGA</p><h1>Ajukan Harga</h1>
    <p class="muted">{{ $product['name'] }}</p>
    <div class="range-box">
        <small>Rentang harga dari seller</small>
        {{-- GANTI RANGE HARGA DI app/Support/DummyData.php --}}
        <strong>Rp {{ number_format($product['min'], 0, ',', '.') }} – Rp {{ number_format($product['max'], 0, ',', '.') }}</strong>
    </div>
    @if(session('bid_waiting'))<div class="success">Menunggu persetujuan seller. Notifikasi penawaran telah dikirim.</div>@endif
    @if($errors->any())<div class="alert">{{ $errors->first() }}</div>@endif
    <form method="POST" action="{{ route('product.bid.store', $product['id']) }}" data-bid-form data-min="{{ $product['min'] }}" data-max="{{ $product['max'] }}">
        @csrf
        <label>Harga penawaran Anda
            <div class="currency-input"><span>Rp</span><input name="amount" data-rupiah-input inputmode="numeric" autocomplete="off" placeholder="Contoh: 95.000" value="{{ old('amount') }}"></div>
        </label>
        <p class="field-hint" data-bid-hint>Masukkan harga di dalam rentang seller.</p>
        <button class="primary-btn" type="submit" data-bid-submit disabled>Pasang Harga</button>
    </form>
</div>
@endsection
@push('styles')<link rel="stylesheet" href="{{ asset('css/product.css') }}">@endpush
@push('scripts')<script src="{{ asset('js/bid.js') }}"></script>@endpush
