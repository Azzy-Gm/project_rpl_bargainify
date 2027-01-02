<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProdukController extends Controller
{
    public function index(Request $request)
    {
        $kata = trim((string) $request->query('q', ''));

        $daftarProduk = Product::with(['images', 'seller'])
            ->whereIn('sts_prod', ['active', 'sold'])
            ->when($kata !== '', fn ($q) => $q->where('nama', 'like', "%{$kata}%"))
            ->latest('prod_id')
            ->get();

        return view('home.index', ['daftarProduk' => $daftarProduk]);
    }

    public function show(int $id)
    {
        $product = Product::with(['images', 'seller', 'bids.buyer', 'bids.transaction.shipment'])->findOrFail($id);
        $isOwner = Auth::check() && (int) Auth::id() === (int) $product->seller_id;

        if (! $isOwner && ! in_array($product->sts_prod, ['active', 'sold'], true)) {
            abort(404);
        }

        $sortedBids = $product->bids
            ->sortBy([
                ['nominal', 'desc'],
                ['created_at', 'desc'],
                ['bid_id', 'desc'],
            ])
            ->values();

        $hasActiveTransaction = $product->bids->contains(
            fn ($bid): bool => $bid->transaction !== null && in_array($bid->transaction->sts_trans, ['unpaid', 'paid'], true)
        );

        $sellerTransaction = null;
        if ($isOwner) {
            $sellerTransaction = $product->bids
                ->map(fn ($bid) => $bid->transaction)
                ->filter(fn ($transaction): bool => $transaction !== null && in_array($transaction->sts_trans, ['paid', 'completed'], true))
                ->sortByDesc('trans_id')
                ->first();
        }

        $myPendingBid = null;
        $myLatestBid = null;

        if (Auth::check() && ! $isOwner) {
            $myBids = $product->bids
                ->where('buyer_id', Auth::id())
                ->sortByDesc('bid_id')
                ->values();

            $myPendingBid = $myBids->firstWhere('sts_bid', 'pending');
            $myLatestBid = $myBids->first();
        }

        return view('products.show', compact('product', 'isOwner', 'sortedBids', 'hasActiveTransaction', 'sellerTransaction', 'myPendingBid', 'myLatestBid'));
    }
}
