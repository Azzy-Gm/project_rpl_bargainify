@extends('layouts.app')
@section('title', 'Tambah Produk')
@section('content')
<div class="form-panel narrow-page">
    <a class="back-link" href="{{ route('home') }}">← Kembali ke beranda</a>
    <p class="eyebrow">AREA PENJUAL</p><h1>Tambah Produk</h1>
    @if($errors->any())
        <div class="alert">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif
    <form method="POST" action="{{ route('product.store') }}" enctype="multipart/form-data" class="stack-form">
        @csrf
        <label>
            Foto produk (opsional, maks. 5 foto, masing-masing maks. 2 MB)
            <input type="file" name="foto[]" id="productPhotosInput" accept="image/jpeg,image/png,image/webp" multiple data-max-files="5">
            <small class="muted">Foto pertama yang dipilih akan menjadi thumbnail utama.</small>
        </label>
        <div class="upload-preview-grid" id="productPhotosPreview" hidden></div>

        <label>Nama produk<input name="name" maxlength="100" value="{{ old('name') }}" required></label>
        <label>Harga (Rp)<input type="number" name="price" min="1" value="{{ old('price') }}" required></label>
        <label>Harga tawar terendah (Rp)<input type="number" name="min" min="1" value="{{ old('min') }}" required></label>
        <label>Lokasi<input name="location" maxlength="100" value="{{ old('location') }}" required></label>
        <label>Deskripsi<textarea name="description" rows="4" maxlength="1000" required>{{ old('description') }}</textarea></label>
        <button class="primary-btn" type="submit">Simpan Produk</button>
    </form>
</div>
@endsection
@push('styles')<link rel="stylesheet" href="{{ asset('css/product.css') }}">@endpush
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const input = document.getElementById('productPhotosInput');
    const preview = document.getElementById('productPhotosPreview');
    if (!input || !preview) return;

    const maxFiles = Number(input.dataset.maxFiles || 5);

    input.addEventListener('change', () => {
        preview.innerHTML = '';
        const files = Array.from(input.files || []);
        if (files.length === 0) {
            preview.hidden = true;
            return;
        }
        if (files.length > maxFiles) {
            alert(`Maksimal ${maxFiles} foto yang dapat diunggah.`);
        }
        files.slice(0, maxFiles).forEach((file, index) => {
            if (!file.type.startsWith('image/')) return;
            const item = document.createElement('div');
            item.className = 'upload-preview-item';
            const img = document.createElement('img');
            img.src = URL.createObjectURL(file);
            img.alt = file.name;
            img.onload = () => URL.revokeObjectURL(img.src);
            item.appendChild(img);
            if (index === 0) {
                const badge = document.createElement('span');
                badge.className = 'upload-thumb-badge';
                badge.textContent = 'Utama';
                item.appendChild(badge);
            }
            preview.appendChild(item);
        });
        preview.hidden = preview.children.length === 0;
    });
});
</script>
@endpush
