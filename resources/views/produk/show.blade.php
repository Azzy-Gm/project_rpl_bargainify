@extends('layouts.app')

@section('title', 'Detail Produk')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/produk.css') }}">
@endpush

@section('content')
    <a href="{{ route('home') }}" class="kembali">&larr; Kembali</a>

    <div class="detail-produk">
        @include('produk.partials.galeri')
        <div>
            @include('produk.partials.info')
            @include('produk.partials.deskripsi')
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/produk.js') }}"></script>
@endpush
