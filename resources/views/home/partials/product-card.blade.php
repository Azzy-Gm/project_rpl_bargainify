<a href="{{ route('produk.show', $produk['id']) }}" class="kartu-produk">
    <img src="{{ asset($produk['foto'][0]) }}" alt="{{ $produk['nama'] }}">
    <div class="kartu-isi">
        <strong class="harga">Rp{{ number_format($produk['harga'], 0, ',', '.') }}</strong>
        <span class="nama">{{ $produk['nama'] }}</span>
        <small>{{ $produk['lokasi'] }}</small>
    </div>
</a>
