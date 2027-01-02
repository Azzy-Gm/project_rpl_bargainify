@extends('layouts.app')
@section('title', $product->nama . ' - Bargainify')
@section('content')
<div class="detail-grid">
    <section class="gallery-column">
        @php
            $images = $product->images->sortBy('urutan')->values();
            $imageUrls = $images->map(fn ($img) => $img->url)->values();
        @endphp
        <div class="carousel-stage" id="productCarousel" data-images='@json($imageUrls)'>
            @if($imageUrls->isNotEmpty())
                <img class="carousel-main-img" id="carouselMainImg" src="{{ $imageUrls->first() }}" alt="{{ $product->nama }}">
                @if($imageUrls->count() > 1)
                    <button type="button" class="carousel-arrow carousel-prev" id="carouselPrev" aria-label="Foto sebelumnya">&lsaquo;</button>
                    <button type="button" class="carousel-arrow carousel-next" id="carouselNext" aria-label="Foto berikutnya">&rsaquo;</button>
                    <span class="carousel-counter" id="carouselCounter">1 / {{ $imageUrls->count() }}</span>
                @endif
            @else
                <span class="carousel-placeholder">Belum ada foto</span>
            @endif
        </div>

        @if($imageUrls->count() > 1)
            <div class="carousel-thumbs" id="carouselThumbs">
                @foreach($imageUrls as $index => $url)
                    <button
                        type="button"
                        class="carousel-thumb {{ $index === 0 ? 'is-active' : '' }}"
                        data-index="{{ $index }}"
                        aria-label="Lihat foto {{ $index + 1 }}"
                    >
                        <img src="{{ $url }}" alt="{{ $product->nama }} foto {{ $index + 1 }}">
                    </button>
                @endforeach
            </div>
        @endif
    </section>

    <section class="detail-panel">
        <a class="back-link" href="{{ $isOwner ? route('profile') : route('home') }}">
            ← Kembali ke {{ $isOwner ? 'Profil' : 'Beranda' }}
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

        <p class="eyebrow">{{ strtoupper($product->kategori) }} &middot; {{ strtoupper($product->sts_prod) }}</p>
        <h1>{{ $product->nama }}</h1>
        <div class="price-large">Rp {{ number_format((float) $product->harga, 0, ',', '.') }}</div>
        <p class="location-line">
            ⌖ {{ $product->seller?->alamat ?? '-' }} &middot; Kondisi: {{ $product->kondisi }} &middot; Nego: {{ $product->opsi_nego ? 'Ya' : 'Tidak' }}
        </p>

        @if($product->sts_prod === 'sold')
            <div style="margin-bottom:14px">
                <span class="bid-status-badge badge-sold">Produk Sudah Terjual</span>
            </div>
        @elseif($hasActiveTransaction)
            <div style="margin-bottom:14px">
                <span class="bid-status-badge badge-pending">Sedang dalam proses transaksi</span>
            </div>
        @endif

        <h3>Deskripsi</h3>
        <p class="description">{{ $product->deskripsi }}</p>

        <div class="seller-card">
            <span class="avatar">{{ strtoupper(mb_substr($product->seller?->nama ?? 'S', 0, 1)) }}</span>
            <div>
                <b>{{ $product->seller?->nama ?? 'Penjual' }}</b>
                <small>{{ $product->seller?->alamat ?? '-' }}</small>
            </div>
        </div>

        @if($isOwner)
            @php
                $pendingBidsCount = $sortedBids->where('sts_bid', 'pending')->count();
            @endphp

            @if($sellerTransaction)
                @php
                    $sellerShipment = $sellerTransaction->shipment;
                    $sellerShipStatus = $sellerShipment?->sts_kirim;
                    $sellerBuyerName = $sellerTransaction->buyer?->nama
                        ?? $product->bids->firstWhere('bid_id', $sellerTransaction->bid_id)?->buyer?->nama
                        ?? 'Buyer';
                    $shipStatusMeta = match ($sellerShipStatus) {
                        'pending_approval' => ['label' => 'Perlu Persetujuan Jadwal', 'class' => 'badge-pending'],
                        'scheduled' => ['label' => 'Dijadwalkan', 'class' => 'badge-accepted'],
                        'in_transit' => ['label' => 'Dalam Pengiriman', 'class' => 'badge-pending'],
                        'delivered' => ['label' => 'Tiba di Tujuan', 'class' => 'badge-accepted'],
                        'rejected' => ['label' => 'Jadwal Ditolak (Menunggu Jadwal Ulang)', 'class' => 'badge-rejected'],
                        default => ['label' => 'Menunggu Buyer menjadwalkan kurir', 'class' => 'badge-cancelled'],
                    };
                @endphp
                <div class="bid-box" style="margin-top:0;margin-bottom:18px">
                    <div class="bid-box-header">
                        <h3>Ringkasan Transaksi #{{ $sellerTransaction->trans_id }}</h3>
                        <span class="bid-status-badge badge-accepted">{{ strtoupper($sellerTransaction->sts_trans) }}</span>
                    </div>
                    <div class="bid-nominal">Rp {{ number_format((float) $sellerTransaction->total_byr, 0, ',', '.') }}</div>
                    <small class="muted">Buyer: <strong>{{ $sellerBuyerName }}</strong></small>
                    <div style="margin-top:10px">
                        <span class="bid-status-badge {{ $shipStatusMeta['class'] }}">{{ $shipStatusMeta['label'] }}</span>
                    </div>
                    <a
                        class="primary-btn block-btn"
                        style="margin-top:14px"
                        href="{{ route('transactions.shipment', $sellerTransaction->trans_id) }}"
                    >
                        {{ $sellerShipStatus === 'pending_approval' ? 'Tinjau / Terima Jadwal Pengiriman' : 'Kelola Pengiriman & Tracking' }}
                    </a>
                </div>
            @endif

            <div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:20px">
                <button type="button" class="primary-btn" data-open-modal="sellerBidsModal">
                    Lihat Penawaran Masuk
                    @if($pendingBidsCount > 0)
                        <span style="margin-left:8px;background:#fff;color:#4c2a85;border-radius:30px;padding:2px 8px;font-size:11px;font-weight:800">{{ $pendingBidsCount }}</span>
                    @endif
                </button>
                <a class="outline-btn" href="{{ route('product.bids', $product->prod_id) }}">Halaman Daftar Bid ({{ $sortedBids->count() }})</a>
                @if($product->sts_prod !== 'sold')
                    <a class="outline-btn" href="{{ route('product.edit', $product->prod_id) }}">Edit Produk</a>
                    <form method="POST" action="{{ route('product.destroy', $product->prod_id) }}" onsubmit="return confirm('Yakin ingin menghapus produk ini?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="danger-btn">Hapus Produk</button>
                    </form>
                @endif
            </div>

            <div class="modal-backdrop" id="sellerBidsModal" hidden role="dialog" aria-modal="true" aria-labelledby="sellerBidsModalTitle">
                <div class="modal-card" style="width:min(620px,100%);max-height:85vh;overflow-y:auto">
                    <button type="button" class="modal-close" data-close-modal aria-label="Tutup">&times;</button>
                    <p class="eyebrow">KELOLA PENAWARAN</p>
                    <h2 id="sellerBidsModalTitle" style="margin-bottom:6px">Penawaran Masuk</h2>
                    <p class="muted" style="margin:0 0 18px;font-size:13px">
                        {{ $product->nama }} &middot; Harga Jual: <strong>Rp {{ number_format((float) $product->harga, 0, ',', '.') }}</strong>
                    </p>

                    @forelse($sortedBids as $bid)
                        <div class="bid-row">
                            <div>
                                <div class="bid-item-head">
                                    <b>{{ $bid->buyer?->nama ?? 'Buyer' }}</b>
                                    <span class="bid-status-badge badge-{{ $bid->sts_bid }}">{{ ucfirst($bid->sts_bid) }}</span>
                                </div>
                                <span class="bid-nominal">Rp {{ number_format((float) $bid->nominal, 0, ',', '.') }}</span>
                                <small>{{ $bid->created_at?->format('d M Y H:i') ?? '-' }}</small>
                                @if($bid->sts_bid === 'accepted' && $bid->transaction)
                                    <div class="va-summary">
                                        VA: <strong>{{ $bid->transaction->no_va }}</strong> &middot;
                                        Status: {{ strtoupper($bid->transaction->sts_trans) }} &middot;
                                        Batas bayar: {{ $bid->transaction->batas_byr?->format('d M Y H:i') }}
                                    </div>
                                @endif
                            </div>

                            @if($bid->sts_bid === 'pending' && $product->sts_prod === 'active' && ! $hasActiveTransaction)
                                <div class="bid-actions">
                                    <form method="POST" action="{{ route('bids.accept', $bid->bid_id) }}" onsubmit="return confirm('Terima penawaran ini (Deal)? Penawaran lain akan otomatis ditolak dan transaksi pembayaran akan dibuat.');">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="mini-accept">Terima / Deal</button>
                                    </form>
                                    <form method="POST" action="{{ route('bids.reject', $bid->bid_id) }}" onsubmit="return confirm('Tolak penawaran ini?');">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="mini-reject">Tolak</button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="empty-state">Belum ada penawaran masuk untuk produk ini.</div>
                    @endforelse
                </div>
            </div>
        @else
            @if($product->sts_prod === 'sold')
                <div class="alert">Produk Sudah Terjual. Form penawaran dinonaktifkan.</div>
                @if($myLatestBid && $myLatestBid->sts_bid === 'accepted' && $myLatestBid->transaction && $myLatestBid->transaction->sts_trans === 'completed')
                    <div class="va-summary">
                        Transaksi Anda sebesar <strong>Rp {{ number_format((float) $myLatestBid->nominal, 0, ',', '.') }}</strong> telah selesai.<br>
                        Nomor VA: <strong>{{ $myLatestBid->transaction->no_va }}</strong><br>
                        Status Transaksi: <strong>COMPLETED</strong>
                        <div style="margin-top:12px">
                            <a class="primary-btn block-btn" href="{{ route('transactions.shipment', $myLatestBid->transaction->trans_id) }}">
                                Lihat Halaman Pengiriman
                            </a>
                        </div>
                    </div>
                @endif
            @elseif($product->sts_prod !== 'active')
                <div class="alert">Produk ini sedang menunggu moderasi dan belum tersedia untuk ditawar.</div>
            @elseif($hasActiveTransaction)
                @if($myLatestBid && $myLatestBid->sts_bid === 'accepted' && $myLatestBid->transaction && in_array($myLatestBid->transaction->sts_trans, ['unpaid', 'paid'], true))
                    <div class="va-summary">
                        Selamat! Penawaran Anda sebesar <strong>Rp {{ number_format((float) $myLatestBid->nominal, 0, ',', '.') }}</strong> diterima.<br>
                        Nomor VA: <strong>{{ $myLatestBid->transaction->no_va }}</strong><br>
                        Status Transaksi: <strong>{{ strtoupper($myLatestBid->transaction->sts_trans) }}</strong><br>
                        Batas Bayar: {{ $myLatestBid->transaction->batas_byr?->format('d M Y H:i') }}
                        <div style="margin-top:12px">
                            @if($myLatestBid->transaction->sts_trans === 'unpaid')
                                <a class="primary-btn block-btn" href="{{ route('transactions.payment', $myLatestBid->transaction->trans_id) }}">
                                    Lanjut ke Pembayaran VA
                                </a>
                            @else
                                <a class="primary-btn block-btn" href="{{ route('transactions.shipment', $myLatestBid->transaction->trans_id) }}">
                                    Lihat Halaman Pengiriman
                                </a>
                            @endif
                        </div>
                    </div>
                @else
                    <div class="fixed-price-box">Sedang dalam proses transaksi. Penawaran sementara ditutup.</div>
                @endif
            @elseif(! $product->opsi_nego)
                <div class="fixed-price-box">Harga Pas (Tidak dapat dinego)</div>
            @else
                @auth
                    @if($myPendingBid)
                        <div class="bid-box" style="margin-bottom:12px">
                            <div class="bid-box-header">
                                <h3>Penawaran Aktif Anda</h3>
                                <span class="bid-status-badge badge-pending">Pending</span>
                            </div>
                            <div class="bid-nominal">Rp {{ number_format((float) $myPendingBid->nominal, 0, ',', '.') }}</div>
                            <small class="muted">Diajukan pada {{ $myPendingBid->created_at?->format('d M Y H:i') ?? '-' }}</small>
                            <button type="button" class="primary-btn block-btn" data-open-modal="buyerBidModal">
                                Kelola Penawaran Saya
                            </button>
                        </div>
                    @else
                        @if($myLatestBid && $myLatestBid->sts_bid === 'accepted' && $myLatestBid->transaction && in_array($myLatestBid->transaction->sts_trans, ['cancelled', 'refunded'], true))
                            <div class="alert" style="margin-bottom:12px">
                                Transaksi terakhir Anda (Rp {{ number_format((float) $myLatestBid->nominal, 0, ',', '.') }}) telah
                                <strong>{{ $myLatestBid->transaction->sts_trans === 'cancelled' ? 'dibatalkan' : 'dikembalikan (refund)' }}</strong>.
                                Produk masih tersedia dan Anda dapat mengajukan penawaran baru.
                            </div>
                        @elseif($myLatestBid && in_array($myLatestBid->sts_bid, ['rejected', 'cancelled'], true))
                            <div class="bid-box" style="margin-bottom:12px">
                                <div class="bid-box-header">
                                    <h3>Riwayat Penawaran Terakhir</h3>
                                    <span class="bid-status-badge badge-{{ $myLatestBid->sts_bid }}">{{ ucfirst($myLatestBid->sts_bid) }}</span>
                                </div>
                                <small class="muted">
                                    Rp {{ number_format((float) $myLatestBid->nominal, 0, ',', '.') }} &middot; {{ $myLatestBid->created_at?->format('d M Y H:i') ?? '-' }}
                                </small>
                            </div>
                        @endif

                        <button type="button" class="primary-btn block-btn" data-open-modal="buyerBidModal">
                            Ajukan Penawaran (Bid)
                        </button>
                    @endif

                    <div class="modal-backdrop" id="buyerBidModal" {{ $errors->has('nominal') ? '' : 'hidden' }} role="dialog" aria-modal="true" aria-labelledby="buyerBidModalTitle">
                        <div class="modal-card" style="max-height:85vh;overflow-y:auto">
                            <button type="button" class="modal-close" data-close-modal aria-label="Tutup">&times;</button>
                            <p class="eyebrow">NEGOSIASI HARGA</p>
                            <h2 id="buyerBidModalTitle" style="margin-bottom:8px">
                                {{ $myPendingBid ? 'Kelola Penawaran' : 'Ajukan Penawaran' }}
                            </h2>

                            <div class="range-box" style="margin:14px 0 18px">
                                <small>{{ $product->nama }}</small>
                                <strong>Harga Jual: Rp {{ number_format((float) $product->harga, 0, ',', '.') }}</strong>
                                <small>Batas maksimal penawaran: Rp {{ number_format((float) $product->harga, 0, ',', '.') }}</small>
                            </div>

                            @if($errors->has('nominal'))
                                <div class="alert">{{ $errors->first('nominal') }}</div>
                            @endif

                            @if($myPendingBid)
                                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px">
                                    <div>
                                        <small class="muted">Nominal saat ini</small>
                                        <div class="bid-nominal">Rp {{ number_format((float) $myPendingBid->nominal, 0, ',', '.') }}</div>
                                    </div>
                                    <span class="bid-status-badge badge-pending">Pending</span>
                                </div>

                                <form class="bid-form" method="POST" action="{{ route('bids.update', $myPendingBid->bid_id) }}">
                                    @csrf
                                    @method('PUT')
                                    <label for="nominal_update">Ubah Nominal Bid (Rp)</label>
                                    <input
                                        id="nominal_update"
                                        type="number"
                                        name="nominal"
                                        min="1"
                                        max="{{ (int) $product->harga }}"
                                        step="1"
                                        value="{{ old('nominal', (int) $myPendingBid->nominal) }}"
                                        required
                                    >
                                    <p class="bid-hint">Masukkan nominal lebih dari Rp 0 dan maksimal Rp {{ number_format((float) $product->harga, 0, ',', '.') }}.</p>
                                    <button type="submit" class="primary-btn block-btn" style="margin-top:4px">Ubah Nominal Bid</button>
                                </form>

                                <form method="POST" action="{{ route('bids.cancel', $myPendingBid->bid_id) }}" style="margin-top:10px" onsubmit="return confirm('Yakin ingin membatalkan penawaran ini?');">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="danger-btn block-btn" style="margin-top:0">Batalkan Penawaran</button>
                                </form>
                            @else
                                <form class="bid-form" method="POST" action="{{ route('bids.store', $product->prod_id) }}">
                                    @csrf
                                    <label for="nominal">Nominal Penawaran (Rp)</label>
                                    <input
                                        id="nominal"
                                        type="number"
                                        name="nominal"
                                        min="1"
                                        max="{{ (int) $product->harga }}"
                                        step="1"
                                        placeholder="Contoh: {{ max(1, (int) ($product->harga * 0.85)) }}"
                                        value="{{ old('nominal') }}"
                                        required
                                    >
                                    <p class="bid-hint">Maksimal Rp {{ number_format((float) $product->harga, 0, ',', '.') }} (harga jual produk).</p>
                                    <button type="submit" class="primary-btn block-btn" style="margin-top:4px">Kirim Penawaran</button>
                                </form>
                            @endif
                        </div>
                    </div>
                @else
                    <div class="bid-box">
                        <h3>Tertarik Menawar Produk Ini?</h3>
                        <p class="bid-hint" style="margin:6px 0 12px">Silakan login terlebih dahulu untuk mengajukan penawaran harga.</p>
                        <a class="primary-btn block-btn" href="{{ route('login') }}">Login untuk Ajukan Bid</a>
                    </div>
                @endauth
            @endif
        @endif
    </section>
</div>
@endsection
@push('styles')<link rel="stylesheet" href="{{ asset('css/product.css') }}">@endpush
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const openModal = (modal) => {
        if (!modal) return;
        modal.hidden = false;
        document.body.style.overflow = 'hidden';
    };

    const closeModal = (modal) => {
        if (!modal) return;
        modal.hidden = true;
        document.body.style.overflow = '';
    };

    document.querySelectorAll('[data-open-modal]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            const targetId = trigger.getAttribute('data-open-modal');
            openModal(document.getElementById(targetId));
        });
    });

    document.querySelectorAll('.modal-backdrop').forEach((modal) => {
        modal.querySelector('[data-close-modal]')?.addEventListener('click', () => closeModal(modal));
        modal.addEventListener('click', (event) => {
            if (event.target === modal) {
                closeModal(modal);
            }
        });
        if (!modal.hidden) {
            document.body.style.overflow = 'hidden';
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            document.querySelectorAll('.modal-backdrop:not([hidden])').forEach(closeModal);
        }
    });

    const carousel = document.getElementById('productCarousel');
    if (carousel) {
        let images = [];
        try {
            images = JSON.parse(carousel.getAttribute('data-images') || '[]');
        } catch {
            images = [];
        }

        if (images.length > 1) {
            const mainImg = document.getElementById('carouselMainImg');
            const counter = document.getElementById('carouselCounter');
            const prevBtn = document.getElementById('carouselPrev');
            const nextBtn = document.getElementById('carouselNext');
            const thumbs = document.querySelectorAll('#carouselThumbs .carousel-thumb');
            let current = 0;

            const showSlide = (idx) => {
                current = (idx + images.length) % images.length;
                if (mainImg) mainImg.src = images[current];
                if (counter) counter.textContent = `${current + 1} / ${images.length}`;
                thumbs.forEach((thumb, i) => thumb.classList.toggle('is-active', i === current));
            };

            prevBtn?.addEventListener('click', () => showSlide(current - 1));
            nextBtn?.addEventListener('click', () => showSlide(current + 1));
            thumbs.forEach((thumb) => {
                thumb.addEventListener('click', () => showSlide(Number(thumb.dataset.index || 0)));
            });

            document.addEventListener('keydown', (event) => {
                const tag = (document.activeElement?.tagName || '').toLowerCase();
                if (['input', 'textarea', 'select'].includes(tag)) return;
                if (document.querySelector('.modal-backdrop:not([hidden])')) return;
                if (event.key === 'ArrowLeft') showSlide(current - 1);
                if (event.key === 'ArrowRight') showSlide(current + 1);
            });
        }
    }
});
</script>
@endpush
