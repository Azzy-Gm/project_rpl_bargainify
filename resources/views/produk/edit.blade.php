@extends('layouts.app')
@section('title', 'Edit Produk - ' . $product->nama)
@section('content')
@php
    $existingImages = $product->images->sortBy('urutan')->values();
    $remainingSlots = max(0, 5 - $existingImages->count());
@endphp
<div class="form-panel narrow-page">
    <a class="back-link" href="{{ route('profile') }}">← Kembali ke Profil</a>
    <p class="eyebrow">PRODUK SAYA</p>
    <h1>Edit Produk</h1>

    @if(session('success'))<div class="success">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="alert">{{ session('error') }}</div>@endif
    @if($errors->any())
        <div class="alert">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    @if($existingImages->isNotEmpty())
        <div style="margin-bottom:20px">
            <label style="margin-bottom:8px">Foto Saat Ini ({{ $existingImages->count() }} / 5)</label>
            <div class="existing-images-grid">
                @foreach($existingImages as $img)
                    <div class="existing-image-card">
                        <img src="{{ $img->url }}" alt="{{ $product->nama }}">
                        @if($loop->first)
                            <span class="upload-thumb-badge">Thumbnail</span>
                        @endif
                        <form method="POST" action="{{ route('product.images.destroy', [$product->prod_id, $img->img_id]) }}" onsubmit="return confirm('Hapus foto ini?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="existing-image-del" title="Hapus foto">&times;</button>
                        </form>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <form method="POST" action="{{ route('product.update', $product->prod_id) }}" enctype="multipart/form-data" class="stack-form">
        @csrf
        @method('PUT')
        <label>
            Tambah foto produk ({{ $remainingSlots > 0 ? "sisa slot: {$remainingSlots} foto" : 'slot penuh 5/5 — hapus foto lama untuk menambah' }})
            <input
                type="file"
                name="foto[]"
                id="editProductPhotosInput"
                accept="image/jpeg,image/png,image/webp"
                multiple
                data-max-files="{{ $remainingSlots }}"
                @disabled($remainingSlots === 0)
            >
            <small class="muted">Format JPG/PNG/WebP, maks. 2 MB per foto. Total foto maksimal 5.</small>
        </label>
        <div class="upload-preview-grid" id="editProductPhotosPreview" hidden></div>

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
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const input = document.getElementById('editProductPhotosInput');
    const preview = document.getElementById('editProductPhotosPreview');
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
            alert(`Anda hanya dapat menambahkan maksimal ${maxFiles} foto lagi.`);
        }
        files.slice(0, maxFiles).forEach((file) => {
            if (!file.type.startsWith('image/')) return;
            const item = document.createElement('div');
            item.className = 'upload-preview-item';
            const img = document.createElement('img');
            img.src = URL.createObjectURL(file);
            img.alt = file.name;
            img.onload = () => URL.revokeObjectURL(img.src);
            item.appendChild(img);
            preview.appendChild(item);
        });
        preview.hidden = preview.children.length === 0;
    });
});
</script>
@endpush
