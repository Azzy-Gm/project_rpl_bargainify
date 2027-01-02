@extends('layouts.app')
@section('title', 'Pengiriman Pesanan - Bargainify')
@section('content')
@php
    $product = $transaction->bid?->product;
    $thumb = $product?->images?->sortBy('urutan')->first()?->url_foto;
    $shipStatus = $shipment?->sts_kirim;
    $isCompleted = $transaction->sts_trans === 'completed';

    $stepOrder = [
        'pending_approval' => 1,
        'scheduled' => 2,
        'in_transit' => 3,
        'delivered' => 4,
        'completed' => 5,
    ];
    $currentStep = $isCompleted ? 5 : ($stepOrder[$shipStatus] ?? 0);

    $steps = [
        ['index' => 1, 'title' => 'Menunggu Persetujuan Seller', 'desc' => 'Jadwal pengiriman Same Day diajukan oleh pembeli'],
        ['index' => 2, 'title' => 'Dijadwalkan', 'desc' => 'Penjual menyetujui jadwal penjemputan kurir'],
        ['index' => 3, 'title' => 'Dalam Pengiriman', 'desc' => 'Paket telah diserahkan ke kurir Same Day'],
        ['index' => 4, 'title' => 'Tiba di Tujuan', 'desc' => 'Paket tiba di alamat tujuan pembeli'],
        ['index' => 5, 'title' => 'Selesai', 'desc' => 'Bukti terima diunggah & dana diteruskan ke penjual'],
    ];

    $bannerClass = $isCompleted ? 'is-success' : ($shipStatus === 'rejected' ? 'is-danger' : '');
    $bannerIcon = match (true) {
        $isCompleted => '✓',
        $shipStatus === 'rejected' => '!',
        $shipStatus === 'delivered' => '✓',
        $shipStatus === 'in_transit' => '↗',
        $shipStatus === 'scheduled' => '⏱',
        default => '•',
    };
    $bannerTitle = match (true) {
        $isCompleted => 'Pesanan Selesai',
        $shipStatus === 'delivered' => 'Pesanan Tiba di Tujuan',
        $shipStatus === 'in_transit' => 'Pesanan Dalam Pengiriman',
        $shipStatus === 'scheduled' => 'Pengiriman Dijadwalkan',
        $shipStatus === 'pending_approval' => 'Menunggu Persetujuan Seller',
        $shipStatus === 'rejected' => 'Jadwal Pengiriman Ditolak',
        default => 'Atur Jadwal Pengiriman Same Day',
    };
    $bannerSub = match (true) {
        $isCompleted => 'Transaksi selesai dan dana escrow telah diteruskan kepada penjual.',
        $shipStatus === 'rejected' => 'Penjual menolak jadwal sebelumnya. Pembeli dapat mengajukan jadwal ulang.',
        $shipStatus === 'delivered' => $isBuyer ? 'Silakan unggah foto bukti penerimaan untuk menyelesaikan pesanan.' : 'Menunggu pembeli mengonfirmasi penerimaan barang.',
        default => 'Transaksi #' . $transaction->trans_id . ' · Status Transaksi: ' . strtoupper($transaction->sts_trans),
    };

    $minDateTime = now()->addDay()->startOfDay()->format('Y-m-d\TH:i');
    $defaultDateTime = now()->addDay()->setTime(10, 0)->format('Y-m-d\TH:i');
@endphp

<div class="tracking-page narrow-page" style="max-width:860px">
    <a class="back-link" style="margin-bottom:0" href="{{ $product ? route('products.show', $product->prod_id) : route('home') }}">
        ← Kembali ke {{ $product ? 'Detail Produk' : 'Beranda' }}
    </a>

    <div class="tracking-banner {{ $bannerClass }}">
        <span>{{ $bannerIcon }}</span>
        <div>
            <p>Status Pengiriman Same Day</p>
            <h1>{{ $bannerTitle }}</h1>
            <small>{{ $bannerSub }}</small>
        </div>
    </div>

    @if(session('success'))<div class="success" style="margin:0">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="alert" style="margin:0">{{ session('error') }}</div>@endif
    @if($errors->any())
        <div class="alert" style="margin:0">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <section class="tracking-card">
        <h2>Produk dan Transaksi</h2>
        <div class="shipping-product">
            <div class="summary-photo">
                @if($thumb)
                    <img src="{{ asset($thumb) }}" alt="{{ $product?->nama ?? 'Produk' }}">
                @else
                    <span>Foto</span>
                @endif
            </div>
            <div>
                <b>{{ $product?->nama ?? 'Produk Bargainify' }}</b>
                <small>Pembeli: {{ $transaction->buyer?->nama ?? '-' }} &middot; Penjual: {{ $transaction->seller?->nama ?? '-' }}</small>
                <strong>Rp {{ number_format((float) $transaction->total_byr, 0, ',', '.') }}</strong>
            </div>
        </div>
    </section>

    <section class="tracking-card">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:14px">
            <h2 style="margin:0">Tracking Pengiriman</h2>
            @if($isCompleted)
                <span class="ship-badge ship-completed">Selesai</span>
            @elseif($shipStatus)
                <span class="ship-badge ship-{{ $shipStatus }}">{{ str_replace('_', ' ', strtoupper($shipStatus)) }}</span>
            @else
                <span class="ship-badge ship-pending_approval">Belum Dijadwalkan</span>
            @endif
        </div>

        @if($shipment)
            <div class="courier-row">
                <div>
                    <small>Ekspedisi</small>
                    <b>{{ $shipment->ekspedisi }}</b>
                </div>
                <div>
                    <small>Jadwal Pengiriman</small>
                    <b>{{ $shipment->jadwal_kirim?->format('d M Y, H:i') ?? '-' }} WIB</b>
                </div>
            </div>
            <div style="padding:14px 0;border-bottom:1px solid #f0edf4">
                <small style="font-size:11px;color:#85839a">Alamat Tujuan</small>
                <p style="margin:5px 0 0;color:#24213a;line-height:1.5">{{ $shipment->alm_tujuan }}</p>
            </div>
        @endif

        <div class="timeline">
            @foreach($steps as $step)
                @php
                    $isDone = $currentStep >= $step['index'];
                    $isCurrent = $currentStep === $step['index'] && ! $isCompleted;
                @endphp
                <div class="timeline-step {{ $isDone ? 'is-done' : '' }} {{ $isCurrent ? 'is-current' : '' }}">
                    <i></i>
                    <div>
                        <b>{{ $step['title'] }}</b>
                        <small>{{ $step['desc'] }}</small>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- SISI BUYER --}}
    @if($isBuyer && $transaction->sts_trans === 'paid')
        @if(! $shipment || $shipStatus === 'rejected')
            <section class="tracking-card">
                <h2>{{ $shipStatus === 'rejected' ? 'Jadwalkan Ulang Pengiriman Same Day' : 'Jadwalkan Pengiriman Same Day' }}</h2>

                @if($shipStatus === 'rejected')
                    <div class="alert">
                        Jadwal pengiriman sebelumnya ditolak oleh penjual. Silakan pilih ekspedisi atau waktu pengiriman baru (minimal H+1).
                    </div>
                @endif

                <form class="ship-form" method="POST" action="{{ route('shipments.schedule', $transaction->trans_id) }}">
                    @csrf
                    <label for="ekspedisi">
                        Pilih Ekspedisi Same Day
                        <select id="ekspedisi" name="ekspedisi" required>
                            @foreach($couriers as $courier)
                                <option value="{{ $courier }}" @selected(old('ekspedisi', $shipment?->ekspedisi) === $courier)>
                                    {{ $courier }}
                                </option>
                            @endforeach
                        </select>
                    </label>

                    <label for="alm_tujuan">
                        Alamat Tujuan Pengiriman
                        <textarea id="alm_tujuan" name="alm_tujuan" rows="3" required>{{ old('alm_tujuan', $shipment?->alm_tujuan ?? auth()->user()?->alamat) }}</textarea>
                    </label>

                    <label for="jadwal_kirim">
                        Jadwal Pengiriman (Minimal H+1 / Besok)
                        <input
                            id="jadwal_kirim"
                            type="datetime-local"
                            name="jadwal_kirim"
                            min="{{ $minDateTime }}"
                            value="{{ old('jadwal_kirim', $defaultDateTime) }}"
                            required
                        >
                        <span class="ship-hint">Tanggal pengiriman harus minimal besok ({{ now()->addDay()->format('d M Y') }}).</span>
                    </label>

                    <button type="submit" class="primary-btn block-btn" style="margin-top:6px">
                        Ajukan Jadwal Pengiriman
                    </button>
                </form>
            </section>
        @elseif($shipStatus === 'delivered')
            <section class="tracking-card">
                <h2>Konfirmasi Penerimaan Barang</h2>
                <p class="muted" style="margin:0 0 16px;font-size:13px">
                    Unggah foto bukti barang diterima untuk menyelesaikan pesanan dan meneruskan dana escrow kepada penjual.
                </p>

                <form class="ship-form" method="POST" action="{{ route('shipments.complete', $transaction->trans_id) }}" enctype="multipart/form-data">
                    @csrf
                    <label for="bfoto_buy">
                        Foto Bukti Barang Diterima (JPG/PNG/WebP, maks 2 MB)
                        <input id="bfoto_buy" type="file" name="bfoto_buy" accept="image/jpeg,image/png,image/webp" required>
                    </label>
                    <button type="submit" class="primary-btn block-btn" style="margin-top:6px">
                        Pesanan Selesai
                    </button>
                </form>
            </section>
        @endif
    @endif

    {{-- SISI SELLER --}}
    @if($isSeller && $transaction->sts_trans === 'paid')
        @if(! $shipment)
            <section class="tracking-card">
                <h2>Menunggu Penjadwalan dari Pembeli</h2>
                <div class="empty-state">Pembeli belum mengajukan jadwal pengiriman Same Day untuk pesanan ini.</div>
            </section>
        @elseif($shipStatus === 'pending_approval')
            <section class="tracking-card">
                <h2>Konfirmasi Jadwal Pengiriman</h2>
                <p class="muted" style="margin:0 0 14px;font-size:13px">
                    Tinjau jadwal pengiriman Same Day yang diajukan pembeli di atas.
                </p>
                <div class="ship-actions">
                    <form method="POST" action="{{ route('shipments.approve', $transaction->trans_id) }}" onsubmit="return confirm('Setujui jadwal pengiriman ini?');">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="primary-btn">Setujui Jadwal</button>
                    </form>
                    <form method="POST" action="{{ route('shipments.reject', $transaction->trans_id) }}" onsubmit="return confirm('Tolak jadwal pengiriman ini? Pembeli akan diminta menjadwalkan ulang.');">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="danger-btn">Tolak Jadwal</button>
                    </form>
                </div>
            </section>
        @elseif($shipStatus === 'scheduled')
            <section class="tracking-card">
                <h2>Penyerahan Paket ke Kurir</h2>
                <p class="muted" style="margin:0 0 14px;font-size:13px">
                    Setelah paket diserahkan kepada kurir {{ $shipment->ekspedisi }}, perbarui status pengiriman.
                </p>
                <form method="POST" action="{{ route('shipments.update-status', $transaction->trans_id) }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="sts_kirim" value="in_transit">
                    <button type="submit" class="primary-btn block-btn" style="margin-top:0">
                        Serahkan ke Kurir / Mulai Pengiriman
                    </button>
                </form>
            </section>
        @elseif($shipStatus === 'in_transit')
            <section class="tracking-card">
                <h2>Update Status Pengiriman</h2>
                <p class="muted" style="margin:0 0 14px;font-size:13px">
                    Jika paket sudah tiba di alamat tujuan pembeli, tandai sebagai tiba agar pembeli dapat mengonfirmasi penerimaan.
                </p>
                <form method="POST" action="{{ route('shipments.update-status', $transaction->trans_id) }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="sts_kirim" value="delivered">
                    <button type="submit" class="primary-btn block-btn" style="margin-top:0">
                        Tandai Pesanan Tiba
                    </button>
                </form>
            </section>
        @elseif($shipStatus === 'delivered')
            <section class="tracking-card">
                <h2>Menunggu Konfirmasi Pembeli</h2>
                <div class="empty-state">Pesanan sudah ditandai tiba. Menunggu pembeli mengunggah bukti terima dan mengonfirmasi Pesanan Selesai.</div>
            </section>
        @endif
    @endif

    {{-- BUKTI PENERIMAAN SAAT SELESAI --}}
    @if($isCompleted && $shipment?->bfoto_buy)
        <section class="tracking-card">
            <h2>Bukti Penerimaan Barang</h2>
            <p class="muted" style="margin:0 0 8px;font-size:13px">
                Pesanan telah selesai dikonfirmasi oleh pembeli. Produk ditandai terjual (<strong>SOLD</strong>).
            </p>
            <img class="proof-preview" src="{{ asset($shipment->bfoto_buy) }}" alt="Bukti Penerimaan Barang">
        </section>
    @endif

    {{-- LAPORAN TRANSAKSI / SENGKETA --}}
    @if(in_array($transaction->sts_trans, ['paid', 'completed'], true))
        <section class="tracking-card">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">
                <div>
                    <h2 style="margin:0 0 4px">Ada Masalah dengan Transaksi Ini?</h2>
                    <small style="color:#85839a">
                        @if($transaction->reports->isNotEmpty())
                            Terdapat {{ $transaction->reports->count() }} laporan pada transaksi ini.
                        @else
                            Ajukan laporan sengketa agar Admin dapat meninjau transaksi Anda.
                        @endif
                    </small>
                </div>
                <a class="outline-btn" href="{{ route('reports.create', $transaction->trans_id) }}">
                    Laporkan Masalah / Ajukan Sengketa
                </a>
            </div>
        </section>
    @endif
</div>
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('css/shipping.css') }}">
@endpush
