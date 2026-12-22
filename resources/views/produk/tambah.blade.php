@extends('layouts.app')
@section('title', 'Tambah Produk')
@section('content')
<div class="form-panel narrow-page">
    <a class="back-link" href="{{ route('home') }}">← Kembali ke beranda</a>
    <p class="eyebrow">AREA PENJUAL</p><h1>Tambah Produk</h1>
    @if($errors->any())<div class="alert">{{ $errors->first() }}</div>@endif
    <form method="POST" action="{{ route('product.store') }}" enctype="multipart/form-data" class="stack-form">
        @csrf
        <label>Foto produk (opsional, maks. 2 MB)<input type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label>
        <label>Nama produk<input name="name" maxlength="100" value="{{ old('name') }}" required></label>
        <label>Harga (Rp)<input type="number" name="price" min="1" value="{{ old('price') }}" required></label>
        <label>Harga tawar terendah (Rp)<input type="number" name="min" min="1" value="{{ old('min') }}" required></label>
        <label>Harga tawar tertinggi (Rp)<input type="number" name="max" min="1" value="{{ old('max') }}" required></label>
        <label>Lokasi<input name="location" maxlength="100" value="{{ old('location') }}" required></label>
        <label>Deskripsi<textarea name="description" rows="4" maxlength="1000" required>{{ old('description') }}</textarea></label>
        <button class="primary-btn" type="submit">Simpan Produk</button>
    </form>
</div>
@endsection
@push('styles')<link rel="stylesheet" href="{{ asset('css/product.css') }}">@endpush
