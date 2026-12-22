<?php

namespace App\Support;

class DummyData
{
    public static function products(): array
    {
        // GANTI DATA DUMMY PRODUK DI SINI. Sesuaikan harga, lokasi, deskripsi, dan rentang tawar.
        return [
            1 => ['id'=>1, 'name'=>'[Dummy] Smartphone Bekas', 'price'=>100000, 'location'=>'[Dummy] Jakarta', 'description'=>'Deskripsi produk dummy. Silakan ganti dengan kondisi dan detail barang.', 'seller'=>'[Dummy] Toko Seller', 'min'=>80000, 'max'=>120000, 'sold'=>false],
            2 => ['id'=>2, 'name'=>'[Dummy] Laptop Bekas', 'price'=>200000, 'location'=>'[Dummy] Bandung', 'description'=>'Deskripsi produk dummy. Silakan ganti dengan kondisi dan detail barang.', 'seller'=>'[Dummy] Toko Seller', 'min'=>180000, 'max'=>220000, 'sold'=>false],
            3 => ['id'=>3, 'name'=>'[Dummy] Sepeda Bekas', 'price'=>300000, 'location'=>'[Dummy] Surabaya', 'description'=>'Deskripsi produk dummy. Silakan ganti dengan kondisi dan detail barang.', 'seller'=>'[Dummy] Toko Seller', 'min'=>280000, 'max'=>320000, 'sold'=>false],
            4 => ['id'=>4, 'name'=>'[Dummy] Kamera Bekas', 'price'=>400000, 'location'=>'[Dummy] Yogyakarta', 'description'=>'Deskripsi produk dummy. Silakan ganti dengan kondisi dan detail barang.', 'seller'=>'[Dummy] Toko Seller', 'min'=>380000, 'max'=>420000, 'sold'=>false],
            5 => ['id'=>5, 'name'=>'[Dummy] Meja Belajar Bekas', 'price'=>500000, 'location'=>'[Dummy] Depok', 'description'=>'Deskripsi produk dummy. Silakan ganti dengan kondisi dan detail barang.', 'seller'=>'[Dummy] Toko Seller', 'min'=>480000, 'max'=>520000, 'sold'=>false],
            6 => ['id'=>6, 'name'=>'[Dummy] Buku Bekas', 'price'=>600000, 'location'=>'[Dummy] Bogor', 'description'=>'Deskripsi produk dummy. Silakan ganti dengan kondisi dan detail barang.', 'seller'=>'[Dummy] Toko Seller', 'min'=>580000, 'max'=>620000, 'sold'=>false],
        ];
    }

    public static function seedSession($session): void
    {
        if (!$session->has('products')) $session->put('products', self::products());
        if (!$session->has('notifications')) $session->put('notifications', []);
        if (!$session->has('bids')) $session->put('bids', []);
    }
}
