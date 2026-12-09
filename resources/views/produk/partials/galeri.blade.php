{{-- Foto produk: bisa digeser (swipe), tombol panah, atau klik thumbnail --}}
<section class="galeri">
    <div class="galeri-utama">
        <img id="foto-utama" src="{{ asset($produk['foto'][0]) }}" alt="{{ $produk['nama'] }}">
        <button type="button" class="geser kiri" data-geser="-1" aria-label="Foto sebelumnya">&#8249;</button>
        <button type="button" class="geser kanan" data-geser="1" aria-label="Foto berikutnya">&#8250;</button>
    </div>
    <div class="galeri-thumb">
        @foreach ($produk['foto'] as $foto)
            <button type="button" class="thumb" data-foto="{{ asset($foto) }}">
                <img src="{{ asset($foto) }}" alt="Foto produk">
            </button>
        @endforeach
    </div>
</section>
