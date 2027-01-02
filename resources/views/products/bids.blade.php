@extends('layouts.app')
@section('title', 'Daftar Penawaran - ' . $product->nama)
@section('content')
<div class="narrow-page" style="max-width:920px">
    <a class="back-link" href="{{ route('products.show', $product->prod_id) }}">← Kembali ke Detail Produk</a>

    @if(session('success'))<div class="success">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="alert">{{ session('error') }}</div>@endif

    <div class="bids-header-card">
        <div>
            <p class="eyebrow">KELOLA PENAWARAN &middot; {{ strtoupper($product->sts_prod) }}</p>
            <h1>{{ $product->nama }}</h1>
            <p class="location-line" style="margin:6px 0 0">
                Harga Jual: <strong>Rp {{ number_format((float) $product->harga, 0, ',', '.') }}</strong> &middot;
                Nego: {{ $product->opsi_nego ? 'Aktif' : 'Harga Pas' }}
            </p>
        </div>
        @if($product->sts_prod === 'sold')
            <span class="bid-status-badge badge-sold">Produk Sudah Terjual</span>
        @elseif($hasActiveTransaction)
            <span class="bid-status-badge badge-pending">Sedang dalam proses transaksi</span>
        @endif
    </div>

    <div class="bids-stats">
        <div class="stat-card">
            <small>Total Penawaran</small>
            <strong>{{ $bids->count() }}</strong>
        </div>
        <div class="stat-card">
            <small>Menunggu Keputusan</small>
            <strong>{{ $bids->where('sts_bid', 'pending')->count() }}</strong>
        </div>
        <div class="stat-card">
            <small>Penawaran Tertinggi</small>
            <strong>
                @if($bids->isNotEmpty())
                    Rp {{ number_format((float) $bids->max('nominal'), 0, ',', '.') }}
                @else
                    -
                @endif
            </strong>
        </div>
    </div>

    <div class="bids-table-card">
        <h2 style="margin:0 0 10px;font-size:18px">Daftar Bid Masuk</h2>

        @forelse($bids as $bid)
            <div class="bid-row">
                <div>
                    <div class="bid-item-head">
                        <b>{{ $bid->buyer?->nama ?? 'Buyer' }}</b>
                        <span class="bid-status-badge badge-{{ $bid->sts_bid }}">{{ ucfirst($bid->sts_bid) }}</span>
                    </div>
                    <span class="bid-nominal">Rp {{ number_format((float) $bid->nominal, 0, ',', '.') }}</span>
                    <small>Diajukan pada {{ $bid->created_at?->format('d M Y H:i') ?? '-' }}</small>
                    @if($bid->sts_bid === 'accepted' && $bid->transaction)
                        <div class="va-summary">
                            Transaksi dibuat &middot; VA: <strong>{{ $bid->transaction->no_va }}</strong> &middot;
                            Status: <strong>{{ strtoupper($bid->transaction->sts_trans) }}</strong> &middot;
                            Batas Bayar: {{ $bid->transaction->batas_byr?->format('d M Y H:i') }}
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
            <div class="empty-state">Belum ada penawaran yang masuk untuk produk ini.</div>
        @endforelse
    </div>
</div>
@endsection
@push('styles')<link rel="stylesheet" href="{{ asset('css/product.css') }}">@endpush
