@extends('layouts.app')
@section('title', 'Pembayaran Escrow - Bargainify')
@section('content')
@php
    $product = $transaction->bid?->product;
    $thumb = $product?->images?->sortBy('urutan')->first()?->url_foto;
    $isExpired = $transaction->batas_byr && now()->greaterThan($transaction->batas_byr);
    $statusLabels = [
        'unpaid' => 'Menunggu Pembayaran',
        'paid' => 'Sudah Dibayar (Escrow)',
        'completed' => 'Selesai',
        'cancelled' => 'Dibatalkan',
        'refunded' => 'Dana Dikembalikan (Refund)',
    ];
@endphp

<div class="tx-page">
    <a class="back-link" href="{{ $product ? route('products.show', $product->prod_id) : route('home') }}">
        ← Kembali ke {{ $product ? 'Detail Produk' : 'Beranda' }}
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

    <div class="tx-grid">
        <section class="tx-card">
            <div class="tx-header">
                <div>
                    <p class="eyebrow">PEMBAYARAN ESCROW &middot; TRANSAKSI #{{ $transaction->trans_id }}</p>
                    <h1>Pembayaran Virtual Account</h1>
                </div>
                <span class="tx-badge tx-{{ $transaction->sts_trans }}">
                    {{ $statusLabels[$transaction->sts_trans] ?? strtoupper($transaction->sts_trans) }}
                </span>
            </div>

            <div class="tx-product-summary">
                <div class="tx-thumb">
                    @if($thumb)
                        <img src="{{ asset($thumb) }}" alt="{{ $product?->nama ?? 'Produk' }}">
                    @else
                        <span>Foto</span>
                    @endif
                </div>
                <div class="tx-product-meta">
                    <b>{{ $product?->nama ?? 'Produk Bargainify' }}</b>
                    <small>Penjual: {{ $transaction->seller?->nama ?? '-' }}</small>
                    <div class="tx-price">Rp {{ number_format((float) $transaction->total_byr, 0, ',', '.') }}</div>
                </div>
            </div>

            <div class="va-box">
                <small>Nomor Virtual Account (Escrow Bargainify)</small>
                <div class="va-row">
                    <span class="va-number" id="va-number">{{ $transaction->no_va ?? '-' }}</span>
                    @if($transaction->no_va)
                        <button type="button" class="copy-btn" id="copy-va-btn" data-va="{{ $transaction->no_va }}">
                            Salin Nomor VA
                        </button>
                    @endif
                </div>
            </div>

            <div class="countdown-box">
                <div>
                    <small>Tenggat Waktu Pembayaran</small>
                    <strong>{{ $transaction->batas_byr?->format('d M Y, H:i') ?? '-' }} WIB</strong>
                </div>
                @if($transaction->sts_trans === 'unpaid')
                    <span
                        class="countdown-time {{ $isExpired ? 'expired' : '' }}"
                        id="countdown-timer"
                        data-deadline="{{ $transaction->batas_byr?->toIso8601String() }}"
                    >
                        {{ $isExpired ? 'Waktu Habis' : 'Menghitung...' }}
                    </span>
                @endif
            </div>

            @if($transaction->sts_trans === 'unpaid' && ! $isExpired)
                <form class="tx-form" method="POST" action="{{ route('transactions.pay', $transaction->trans_id) }}">
                    @csrf
                    <label for="nominal_bayar">Simulasi Nominal Transfer (Rp)</label>
                    <input
                        id="nominal_bayar"
                        type="number"
                        name="nominal_bayar"
                        min="0"
                        step="1"
                        value="{{ old('nominal_bayar', (int) $transaction->total_byr) }}"
                        placeholder="Masukkan nominal transfer"
                        required
                    >
                    <p class="tx-hint">
                        Gunakan nominal <strong>{{ (int) $transaction->total_byr }}</strong> untuk simulasi pembayaran valid,
                        nominal berbeda (&gt; 0) untuk simulasi refund otomatis, atau <strong>0</strong> untuk simulasi gagal tanpa dana masuk.
                    </p>
                    <button type="submit" class="primary-btn block-btn">Bayar Sekarang</button>
                </form>

                <hr class="tx-divider">

                <form method="POST" action="{{ route('transactions.cancel', $transaction->trans_id) }}" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan transaksi ini?');">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="danger-btn block-btn">Batalkan Transaksi</button>
                </form>
            @elseif($transaction->sts_trans === 'paid' || $transaction->sts_trans === 'completed')
                <div class="success" style="margin-bottom:14px">
                    Pembayaran telah diverifikasi pada {{ $transaction->wkt_trans?->format('d M Y, H:i') ?? '-' }} WIB.
                </div>
                <a class="primary-btn block-btn" href="{{ route('transactions.shipment', $transaction->trans_id) }}">
                    Lanjut ke Halaman Pengiriman
                </a>
            @elseif($transaction->sts_trans === 'refunded')
                <div class="tx-note-box">
                    Pembayaran tidak sesuai dengan total tagihan. Dana simulasi yang masuk telah dikembalikan (<strong>refund</strong>) ke akun Buyer.
                </div>
            @else
                <div class="tx-note-box">
                    Transaksi ini telah <strong>dibatalkan</strong>. Form pembayaran sudah ditutup dan produk kembali tersedia untuk ditawar.
                </div>
            @endif
        </section>

        <aside class="tx-card">
            <h2>Ringkasan Transaksi</h2>
            <div class="tx-detail-list">
                <div class="tx-detail-row">
                    <span>ID Transaksi</span>
                    <b>#{{ $transaction->trans_id }}</b>
                </div>
                <div class="tx-detail-row">
                    <span>Pembeli</span>
                    <b>{{ $transaction->buyer?->nama ?? '-' }}</b>
                </div>
                <div class="tx-detail-row">
                    <span>Penjual</span>
                    <b>{{ $transaction->seller?->nama ?? '-' }}</b>
                </div>
                <div class="tx-detail-row">
                    <span>Total Kesepakatan</span>
                    <b>Rp {{ number_format((float) $transaction->total_byr, 0, ',', '.') }}</b>
                </div>
                <div class="tx-detail-row">
                    <span>Status</span>
                    <b>{{ strtoupper($transaction->sts_trans) }}</b>
                </div>
                <div class="tx-detail-row">
                    <span>Waktu Bayar</span>
                    <b>{{ $transaction->wkt_trans?->format('d M Y, H:i') ?? '-' }}</b>
                </div>
            </div>

            <div class="tx-note-box">
                <strong>Perlindungan Escrow:</strong> Dana Anda ditahan dengan aman oleh Bargainify dan baru diteruskan kepada penjual setelah pesanan dikonfirmasi diterima.
            </div>
        </aside>
    </div>
</div>
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('css/transaction.css') }}">
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const copyBtn = document.getElementById('copy-va-btn');
    if (copyBtn) {
        copyBtn.addEventListener('click', async () => {
            const va = copyBtn.getAttribute('data-va');
            try {
                await navigator.clipboard.writeText(va);
            } catch {
                const input = document.createElement('input');
                input.value = va;
                document.body.appendChild(input);
                input.select();
                document.execCommand('copy');
                document.body.removeChild(input);
            }
            const original = copyBtn.textContent;
            copyBtn.textContent = 'Tersalin!';
            setTimeout(() => { copyBtn.textContent = original; }, 1800);
        });
    }

    const timerEl = document.getElementById('countdown-timer');
    if (timerEl && timerEl.dataset.deadline) {
        const deadline = new Date(timerEl.dataset.deadline).getTime();

        const updateTimer = () => {
            const diff = deadline - Date.now();
            if (diff <= 0) {
                timerEl.textContent = 'Waktu Habis';
                timerEl.classList.add('expired');
                return false;
            }
            const hours = Math.floor(diff / 3600000);
            const minutes = Math.floor((diff % 3600000) / 60000);
            const seconds = Math.floor((diff % 60000) / 1000);
            const pad = (n) => String(n).padStart(2, '0');
            timerEl.textContent = `${pad(hours)}:${pad(minutes)}:${pad(seconds)}`;
            return true;
        };

        if (updateTimer()) {
            const interval = setInterval(() => {
                if (!updateTimer()) {
                    clearInterval(interval);
                }
            }, 1000);
        }
    }
});
</script>
@endpush
