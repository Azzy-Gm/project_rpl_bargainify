@extends('layouts.app')
@section('title', 'Ajukan Laporan Sengketa - Bargainify')
@section('content')
@php
    $product = $transaction->bid?->product;
    $thumbUrl = $product?->images?->sortBy('urutan')->first()?->url;
    $isBuyer = (int) auth()->id() === (int) $transaction->buyer_id;
@endphp

<div class="tx-page" style="max-width:780px">
    <a class="back-link" href="{{ route('transactions.shipment', $transaction->trans_id) }}">
        ← Kembali ke Halaman Pengiriman
    </a>

    @if(session('success'))<div class="success">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="alert">{{ session('error') }}</div>@endif
    @if($errors->any())
        <div class="alert">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <section class="tx-card">
        <div class="tx-header">
            <div>
                <p class="eyebrow">LAPORAN SENGKETA &middot; TRANSAKSI #{{ $transaction->trans_id }}</p>
                <h1>Laporkan Masalah Transaksi</h1>
            </div>
            <span class="tx-badge tx-{{ $transaction->sts_trans }}">
                {{ strtoupper($transaction->sts_trans) }}
            </span>
        </div>

        <div class="tx-product-summary">
            <div class="tx-thumb">
                @if($thumbUrl)
                    <img src="{{ $thumbUrl }}" alt="{{ $product?->nama ?? 'Produk' }}">
                @else
                    <span>Foto</span>
                @endif
            </div>
            <div class="tx-product-meta">
                <b>{{ $product?->nama ?? 'Produk Bargainify' }}</b>
                <small>
                    Anda melapor sebagai <strong>{{ $isBuyer ? 'Pembeli (Buyer)' : 'Penjual (Seller)' }}</strong>
                    &middot; Pihak terkait: {{ $isBuyer ? ($transaction->seller?->nama ?? '-') : ($transaction->buyer?->nama ?? '-') }}
                </small>
                <div class="tx-price" style="font-size:20px">Rp {{ number_format((float) $transaction->total_byr, 0, ',', '.') }}</div>
            </div>
        </div>

        <form class="tx-form" method="POST" action="{{ route('reports.store', $transaction->trans_id) }}" enctype="multipart/form-data">
            @csrf
            <label for="kategori">Kategori / Alasan Laporan</label>
            <select
                id="kategori"
                name="kategori"
                required
                style="width:100%;height:44px;border:1px solid #ddd8e6;border-radius:9px;padding:0 13px;background:#fff;color:#24213a;font-size:14px"
            >
                <option value="">-- Pilih Kategori Masalah --</option>
                @foreach($categories as $category)
                    <option value="{{ $category }}" @selected(old('kategori') === $category)>
                        {{ $category }}
                    </option>
                @endforeach
            </select>

            <label for="kronologi">Deskripsi Kronologi Masalah</label>
            <textarea
                id="kronologi"
                name="kronologi"
                rows="5"
                placeholder="Jelaskan masalah yang Anda alami secara rinci dan jelas agar Admin dapat meninjau sengketa ini..."
                required
                style="width:100%;border:1px solid #ddd8e6;border-radius:9px;padding:12px 13px;background:#fff;color:#24213a;font-size:14px"
            >{{ old('kronologi') }}</textarea>

            <label for="bfoto_laporan">Bukti Foto / Lampiran (Opsional, maks. 5 foto, JPG/PNG/WebP, maks 2 MB/foto)</label>
            <input
                id="bfoto_laporan"
                type="file"
                name="bfoto_laporan[]"
                accept="image/jpeg,image/png,image/webp"
                multiple
                style="height:auto;padding:10px 12px"
            >
            <div id="reportPhotosPreview" style="display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:10px;margin-top:4px" hidden></div>

            <p class="tx-hint">
                Setelah dikirim, laporan akan berstatus <strong>Open</strong> dan seluruh Admin akan menerima notifikasi untuk segera meninjau transaksi ini.
            </p>

            <button type="submit" class="primary-btn block-btn" style="margin-top:6px">
                Kirim Laporan Sengketa
            </button>
        </form>
    </section>

    @if($transaction->reports->isNotEmpty())
        <section class="tx-card" style="margin-top:20px">
            <h2>Riwayat Laporan pada Transaksi Ini</h2>
            <div class="tx-detail-list">
                @foreach($transaction->reports->sortByDesc('rep_id') as $existingReport)
                    <div class="tx-detail-row" style="flex-direction:column;gap:4px">
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap">
                            <b>#{{ $existingReport->rep_id }} &middot; {{ $existingReport->kategori }}</b>
                            <span class="tx-badge {{ match($existingReport->sts_laporan) { 'resolved' => 'tx-paid', 'rejected' => 'tx-cancelled', 'in_review' => 'tx-refunded', default => 'tx-unpaid' } }}">
                                {{ strtoupper(str_replace('_', ' ', $existingReport->sts_laporan)) }}
                            </span>
                        </div>
                        <span>Oleh: {{ $existingReport->pelapor?->nama ?? '-' }} &middot; {{ $existingReport->created_at?->format('d M Y, H:i') ?? '-' }}</span>
                        @if($existingReport->kep_admin)
                            <div class="tx-note-box" style="margin-top:6px">
                                <strong>Keputusan Admin:</strong> {{ $existingReport->kep_admin }}
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('css/transaction.css') }}">
@endpush
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const input = document.getElementById('bfoto_laporan');
    const preview = document.getElementById('reportPhotosPreview');
    if (!input || !preview) return;

    input.addEventListener('change', () => {
        preview.innerHTML = '';
        const files = Array.from(input.files || []);
        if (files.length === 0) {
            preview.hidden = true;
            return;
        }
        if (files.length > 5) {
            alert('Maksimal 5 foto bukti laporan yang dapat diunggah.');
        }
        files.slice(0, 5).forEach((file) => {
            if (!file.type.startsWith('image/')) return;
            const img = document.createElement('img');
            img.src = URL.createObjectURL(file);
            img.alt = file.name;
            img.style.cssText = 'width:100%;aspect-ratio:1/1;object-fit:cover;border-radius:10px;border:1px solid #ddd8e6';
            img.onload = () => URL.revokeObjectURL(img.src);
            preview.appendChild(img);
        });
        preview.hidden = preview.children.length === 0;
    });
});
</script>
@endpush
