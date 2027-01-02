@extends('layouts.app')
@section('title', 'Profil')
@section('content')
<div class="profile-page narrow-page">
    <p class="eyebrow">AKUN SAYA</p>
    <h1>Profil</h1>
    @if(session('success'))<div class="success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert">{{ $errors->first() }}</div>@endif

    <section class="profile-card">
        @php
            $profilePhoto = auth()->user()?->fto_profile ?? session('user.photo');
            $profilePhotoPath = $profilePhoto ? ltrim(preg_replace('#^/?storage/#', '', $profilePhoto), '/') : null;
        @endphp
        @if($profilePhotoPath)
            <img class="profile-photo" src="{{ asset('storage/'.$profilePhotoPath) }}" alt="Foto profil">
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
            <button type="button" class="outline-btn" data-open-tx-modal>
                Riwayat Transaksi
                @if($transactions->isNotEmpty())
                    <span class="count-pill">{{ $transactions->count() }}</span>
                @endif
            </button>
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
                        $thumbUrl = $item->images->sortBy('urutan')->first()?->url;
                    @endphp
                    <article class="my-product-card">
                        <div class="my-product-photo">
                            @if($thumbUrl)
                                <img class="product-image" src="{{ $thumbUrl }}" alt="{{ $item->nama }}">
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

<div class="modal-backdrop" id="transactionHistoryModal" hidden role="dialog" aria-modal="true" aria-labelledby="txModalTitle">
    <div class="modal-card" style="width:min(680px,100%);max-height:85vh;overflow-y:auto">
        <button type="button" class="modal-close" data-close-tx-modal aria-label="Tutup">&times;</button>
        <p class="eyebrow">AKTIVITAS AKUN</p>
        <h2 id="txModalTitle" style="margin-bottom:14px">Riwayat Transaksi</h2>

        <div class="tx-tabs" role="tablist">
            <button type="button" class="tx-tab is-active" data-tx-filter="all">Semua ({{ $transactions->count() }})</button>
            <button type="button" class="tx-tab" data-tx-filter="buyer">
                Pembelian (Buyer) ({{ $transactions->where('buyer_id', auth()->id())->count() }})
            </button>
            <button type="button" class="tx-tab" data-tx-filter="seller">
                Penjualan (Seller) ({{ $transactions->where('seller_id', auth()->id())->count() }})
            </button>
        </div>

        <div class="tx-history-list" id="txHistoryList">
            @forelse($transactions as $tx)
                @php
                    $isBuyer = (int) $tx->buyer_id === (int) auth()->id();
                    $role = $isBuyer ? 'buyer' : 'seller';
                    $product = $tx->bid?->product;
                    $thumbUrl = $product?->images?->sortBy('urutan')->first()?->url;
                    $counterparty = $isBuyer ? ($tx->seller?->nama ?? '-') : ($tx->buyer?->nama ?? '-');
                    $shipStatus = $tx->shipment?->sts_kirim;
                @endphp
                <article class="tx-history-card" data-tx-role="{{ $role }}">
                    <div class="tx-history-thumb">
                        @if($thumbUrl)
                            <img src="{{ $thumbUrl }}" alt="{{ $product?->nama ?? 'Produk' }}">
                        @else
                            <span>Foto</span>
                        @endif
                    </div>
                    <div class="tx-history-body">
                        <div class="tx-history-top">
                            <span class="role-badge role-{{ $role }}">{{ $isBuyer ? 'Buyer' : 'Seller' }}</span>
                            <span class="tx-pill tx-pill-{{ $tx->sts_trans }}">{{ strtoupper($tx->sts_trans) }}</span>
                            @if($shipStatus)
                                <span class="tx-pill tx-pill-{{ $shipStatus }}">{{ strtoupper(str_replace('_', ' ', $shipStatus)) }}</span>
                            @endif
                        </div>
                        <h3 class="tx-history-title">{{ $product?->nama ?? 'Produk Bargainify' }}</h3>
                        <span class="tx-history-meta">
                            #{{ $tx->trans_id }} &middot; {{ $isBuyer ? 'Penjual' : 'Pembeli' }}: {{ $counterparty }}
                            &middot; {{ $tx->created_at?->format('d M Y, H:i') ?? '-' }}
                        </span>
                        <div class="tx-history-bottom">
                            <span class="tx-history-price">Rp {{ number_format((float) $tx->total_byr, 0, ',', '.') }}</span>
                            @if($tx->sts_trans === 'unpaid' && $isBuyer)
                                <a class="primary-btn btn-xs" href="{{ route('transactions.payment', $tx->trans_id) }}">Bayar Sekarang</a>
                            @elseif(in_array($tx->sts_trans, ['paid', 'completed'], true))
                                <a class="primary-btn btn-xs" href="{{ route('transactions.shipment', $tx->trans_id) }}">Lihat Pengiriman</a>
                            @elseif($product)
                                <a class="outline-btn btn-xs" href="{{ route('products.show', $product->prod_id) }}">Detail Produk</a>
                            @endif
                        </div>
                    </div>
                </article>
            @empty
                <div class="empty-state">Belum ada riwayat transaksi.</div>
            @endforelse
            <div class="empty-state" id="txFilterEmpty" hidden>Belum ada riwayat transaksi pada kategori ini.</div>
        </div>
    </div>
</div>

@include('partials.modal-edit-profil')
@endsection
@push('styles')<link rel="stylesheet" href="{{ asset('css/profile.css') }}">@endpush
@push('scripts')
<script src="{{ asset('js/profile.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const txModal = document.getElementById('transactionHistoryModal');
    if (!txModal) return;

    const openTxModal = () => {
        txModal.hidden = false;
        document.body.style.overflow = 'hidden';
    };

    const closeTxModal = () => {
        txModal.hidden = true;
        document.body.style.overflow = '';
    };

    document.querySelector('[data-open-tx-modal]')?.addEventListener('click', openTxModal);
    txModal.querySelector('[data-close-tx-modal]')?.addEventListener('click', closeTxModal);
    txModal.addEventListener('click', (event) => {
        if (event.target === txModal) {
            closeTxModal();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !txModal.hidden) {
            closeTxModal();
        }
    });

    const tabs = txModal.querySelectorAll('[data-tx-filter]');
    const cards = txModal.querySelectorAll('[data-tx-role]');
    const filterEmpty = document.getElementById('txFilterEmpty');

    tabs.forEach((tab) => {
        tab.addEventListener('click', () => {
            const filter = tab.getAttribute('data-tx-filter');
            tabs.forEach((t) => t.classList.toggle('is-active', t === tab));

            let visible = 0;
            cards.forEach((card) => {
                const match = filter === 'all' || card.getAttribute('data-tx-role') === filter;
                card.hidden = !match;
                if (match) visible += 1;
            });

            if (filterEmpty) {
                filterEmpty.hidden = cards.length === 0 || visible > 0;
            }
        });
    });
});
</script>
@endpush
