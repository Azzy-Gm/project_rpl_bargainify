<section class="info-produk">
    <h1>{{ $produk['nama'] }}</h1>
    <p class="harga-besar">Rp{{ number_format($produk['harga'], 0, ',', '.') }}</p>
    <p>{{ $produk['nego'] ? 'Bisa nego' : 'Harga pas' }}</p>
    <p>Penjual: {{ $produk['penjual'] }} &middot; {{ $produk['lokasi'] }}</p>
    {{-- Nanti tombol ini diarahkan ke halaman bidding --}}
    <button type="button" class="btn btn-utama btn-penuh" id="tombol-beli">Beli</button>
    <p class="catatan" id="pesan-beli" hidden>Halaman bidding belum dibuat.</p>
</section>
