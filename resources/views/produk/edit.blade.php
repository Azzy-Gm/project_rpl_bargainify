@extends('layouts.app')
@section('title', 'Edit Produk - ' . $product->nama)
@section('content')
<div class="form-panel narrow-page">
    <a class="back-link" href="{{ route('profile') }}">← Kembali ke Profil</a>
    <p class="eyebrow">PRODUK SAYA</p>
    <h1>Edit Produk</h1>
    @if($errors->any())<div class="alert">{{ $errors->first() }}</div>@endif
    <form method="POST" action="{{ route('product.update', $product->prod_id) }}" enctype="multipart/form-data" class="stack-form">
        @csrf
        @method('PUT')
        <label>Ganti foto produk (opsional, maks. 2 MB)
            <input type="file" name="photo" accept="image/jpeg,image/png,image/webp">
        </label>
        <label>Nama produk
            <input name="nama" maxlength="150" value="{{ old('nama', $product->nama) }}" required>
        </label>
        <label>Harga (Rp)
            <input type="number" name="harga" min="1" value="{{ old('harga', (int) $product->harga) }}" required>
        </label>
        <label>Kategori
            <input name="kategori" maxlength="100" value="{{ old('kategori', $product->kategori) }}" required>
        </label>
        <label>Kondisi
            <input name="kondisi" maxlength="50" value="{{ old('kondisi', $product->kondisi) }}" required>
        </label>
        <label style="flex-direction:row;align-items:center;gap:8px">
            <input type="checkbox" name="opsi_nego" value="1" {{ old('opsi_nego', $product->opsi_nego) ? 'checked' : '' }} style="width:auto">
            <span>Aktifkan opsi negosiasi harga</span>
        </label>
        <label>Deskripsi
            <textarea name="deskripsi" rows="4" maxlength="2000" required>{{ old('deskripsi', $product->deskripsi) }}</textarea>
        </label>
        <button class="primary-btn" type="submit">Simpan Perubahan</button>
    </form>
</div>
@endsection
@push('styles')<link rel="stylesheet" href="{{ asset('css/product.css') }}">@endpush
