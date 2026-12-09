<?php

namespace App\Data;

/**
 * DATA DUMMY, bukan data asli. Hapus file ini kalau produk sudah dari database.
 */
class DummyProduk
{
    public static function semua(): array
    {
        $daftar = [
            [1, 'Smartphone Bekas', 100000, true],
            [2, 'Laptop Bekas', 200000, true],
            [3, 'Sepeda Bekas', 300000, false],
            [4, 'Kamera Bekas', 400000, true],
            [5, 'Meja Belajar Bekas', 500000, false],
            [6, 'Buku Bekas', 600000, true],
        ];

        $foto = ['images/produk-1.svg', 'images/produk-2.svg', 'images/produk-3.svg'];

        return array_map(fn ($p) => [
            'id' => $p[0],
            'nama' => '[Dummy] ' . $p[1],
            'harga' => $p[2],
            'nego' => $p[3],
            'lokasi' => 'Lokasi Penjual',
            'penjual' => 'Nama Penjual',
            'foto' => $foto,
            'deskripsi' => 'Ini deskripsi dummy. Isi dengan kondisi barang, lama pemakaian, '
                . 'kelengkapan, dan kekurangan barang. Teks ini sengaja dibuat panjang '
                . 'supaya tombol Selengkapnya bisa dicoba. Setelah terhubung ke database, '
                . 'bagian ini otomatis diganti dengan deskripsi yang ditulis penjual.',
        ], $daftar);
    }

    public static function cari(int $id): ?array
    {
        foreach (self::semua() as $produk) {
            if ($produk['id'] === $id) {
                return $produk;
            }
        }

        return null;
    }
}
