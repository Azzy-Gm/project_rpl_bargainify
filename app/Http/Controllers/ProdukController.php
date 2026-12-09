<?php

namespace App\Http\Controllers;

use App\Data\DummyProduk;
use Illuminate\Http\Request;

class ProdukController extends Controller
{
    public function index(Request $request)
    {
        $kata = mb_strtolower(trim((string) $request->query('q', '')));

        $daftarProduk = array_filter(
            DummyProduk::semua(),
            fn ($p) => $kata === '' || str_contains(mb_strtolower($p['nama']), $kata)
        );

        return view('home.index', ['daftarProduk' => $daftarProduk]);
    }

    public function show(int $id)
    {
        $produk = DummyProduk::cari($id);
        abort_if($produk === null, 404);

        return view('produk.show', ['produk' => $produk]);
    }
}
