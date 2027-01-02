@extends('layouts.app')
@section('title', 'Profil')
@section('content')
<div class="profile-page narrow-page">
    <p class="eyebrow">AKUN SAYA</p>
    <h1>Profil</h1>
    @if(session('success'))<div class="success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert">{{ $errors->first() }}</div>@endif

    <section class="profile-card">
        @if(session('user.photo'))
            <img class="profile-photo" src="{{ asset('storage/'.session('user.photo')) }}" alt="Foto profil">
        @else
            <span class="profile-photo profile-initial">{{ strtoupper(mb_substr(session('user.name'), 0, 1)) }}</span>
        @endif
        <h2>{{ session('user.name') }}</h2>
        <p>{{ session('user.email') }}</p>
        <div class="profile-details">
            <div><small>Alamat</small><b>{{ session('user.address') }}</b></div>
            <div><small>No. Telepon</small><b>{{ session('user.phone') }}</b></div>
        </div>
        <div class="profile-actions">
            <button type="button" class="primary-btn" data-open-modal>Edit Profil</button>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="outline-btn">Logout</button>
            </form>
        </div>
    </section>

    <section class="my-products-section">
        <div class="section-heading">
            <div>
                <p class="eyebrow">TOKO &amp; JUALAN SAYA</p>
                <h2>Produk Saya</h2>
            </div>
            <a class="primary-btn btn-sm" href="{{ route('product.create') }}">+ Tambah Produk</a>
        </div>

        @if($myProducts->isEmpty())
            <div class="empty-state my-products-empty">
                <p>Anda belum memiliki produk yang dijual.</p>
                <a class="primary-btn btn-sm" href="{{ route('product.create') }}">+ Tambah Produk Pertama</a>
            </div>
        @else
            <div class="my-products-grid">
                @foreach($myProducts as $item)
                    @php
                        $thumb = $item->images->sortBy('urutan')->first()?->url_foto;
                    @endphp
                    <article class="my-product-card">
                        <div class="my-product-photo">
                            @if($thumb)
                                <img class="product-image" src="{{ asset($thumb) }}" alt="{{ $item->nama }}">
                            @else
                                <span>Foto Produk</span>
                            @endif
                            <span class="status-badge status-{{ $item->sts_prod }}">{{ strtoupper($item->sts_prod) }}</span>
                        </div>
                        <div class="my-product-body">
                            <strong>Rp {{ number_format((float) $item->harga, 0, ',', '.') }}</strong>
                            <h3>{{ $item->nama }}</h3>
                            <small>{{ $item->kategori }} &middot; {{ $item->kondisi }}</small>
                            <div class="my-product-actions">
                                <a class="outline-btn btn-xs" href="{{ route('products.show', $item->prod_id) }}">Detail</a>
                                @if($item->sts_prod !== 'sold')
                                    <a class="outline-btn btn-xs" href="{{ route('product.edit', $item->prod_id) }}">Edit</a>
                                    <form method="POST" action="{{ route('product.destroy', $item->prod_id) }}" onsubmit="return confirm('Yakin ingin menghapus produk ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="danger-outline-btn btn-xs">Hapus</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>
</div>
@include('partials.modal-edit-profil')
@endsection
@push('styles')<link rel="stylesheet" href="{{ asset('css/profile.css') }}">@endpush
@push('scripts')<script src="{{ asset('js/profile.js') }}"></script>@endpush
