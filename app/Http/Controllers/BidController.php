<?php

namespace App\Http\Controllers;

use App\Models\Bid;
use App\Models\Notification;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BidController extends Controller
{
    public function index(Product $product): View
    {
        abort_unless((int) $product->seller_id === (int) Auth::id(), 403);

        $product->load(['images', 'seller']);

        $bids = $product->bids()
            ->with(['buyer', 'transaction'])
            ->orderByDesc('nominal')
            ->orderByDesc('created_at')
            ->orderByDesc('bid_id')
            ->get();

        $hasActiveTransaction = $bids->contains(
            fn (Bid $bid): bool => $bid->transaction !== null && in_array($bid->transaction->sts_trans, ['unpaid', 'paid'], true)
        );

        return view('products.bids', compact('product', 'bids', 'hasActiveTransaction'));
    }

    public function store(Request $request, Product $product): RedirectResponse
    {
        abort_if(
            (int) $product->seller_id === (int) Auth::id(),
            403,
            'Anda tidak dapat mengajukan penawaran pada produk Anda sendiri.'
        );

        if ($product->sts_prod !== 'active') {
            return back()->with('error', 'Produk ini tidak tersedia untuk ditawar.');
        }

        if (! $product->opsi_nego) {
            return back()->with('error', 'Produk ini menggunakan harga pas dan tidak dapat dinego.');
        }

        if ($product->hasActiveTransaction()) {
            return back()->with('error', 'Produk sedang dalam proses transaksi dan sementara tidak dapat ditawar.');
        }

        $hasPendingBid = Bid::query()
            ->where('prod_id', $product->prod_id)
            ->where('buyer_id', Auth::id())
            ->where('sts_bid', 'pending')
            ->exists();

        if ($hasPendingBid) {
            return back()->with('error', 'Anda sudah memiliki penawaran aktif (pending) pada produk ini. Silakan ubah nominal penawaran Anda.');
        }

        $maxPrice = (float) $product->harga;

        $data = $request->validate([
            'nominal' => ['required', 'numeric', 'gt:0', 'lte:'.$maxPrice],
        ], [
            'nominal.required' => 'Nominal penawaran wajib diisi.',
            'nominal.numeric' => 'Nominal penawaran harus berupa angka.',
            'nominal.gt' => 'Nominal penawaran harus lebih besar dari Rp 0.',
            'nominal.lte' => 'Nominal penawaran tidak boleh melebihi harga produk (Rp '.number_format($maxPrice, 0, ',', '.').').',
        ]);

        $bid = Bid::create([
            'prod_id' => $product->prod_id,
            'buyer_id' => Auth::id(),
            'nominal' => $data['nominal'],
            'sts_bid' => 'pending',
        ]);

        /** @var User|null $buyer */
        $buyer = Auth::user();
        $buyerName = $buyer?->nama ?? 'Buyer';
        $formattedNominal = number_format((float) $bid->nominal, 0, ',', '.');

        Notification::create([
            'user_id' => $product->seller_id,
            'trans_id' => null,
            'tipe_ntf' => 'bid',
            'judul' => 'Penawaran Baru Masuk',
            'pesan' => "{$buyerName} mengajukan penawaran sebesar Rp {$formattedNominal} untuk produk \"{$product->nama}\".",
            'is_read' => false,
        ]);

        return redirect()
            ->route('products.show', $product->prod_id)
            ->with('success', "Penawaran sebesar Rp {$formattedNominal} berhasil diajukan.");
    }

    public function update(Request $request, Bid $bid): RedirectResponse
    {
        abort_unless((int) $bid->buyer_id === (int) Auth::id(), 403);

        $bid->loadMissing('product');
        $product = $bid->product;

        if (! $product || $product->sts_prod !== 'active') {
            return back()->with('error', 'Produk ini sudah tidak tersedia untuk diubah penawarannya.');
        }

        if (! $product->opsi_nego) {
            return back()->with('error', 'Produk ini tidak dapat dinego.');
        }

        if ($product->hasActiveTransaction()) {
            return back()->with('error', 'Produk sedang dalam proses transaksi sehingga penawaran sementara tidak dapat diubah.');
        }

        if ($bid->sts_bid !== 'pending') {
            return back()->with('error', 'Hanya penawaran berstatus pending yang dapat diubah.');
        }

        $maxPrice = (float) $product->harga;

        $data = $request->validate([
            'nominal' => ['required', 'numeric', 'gt:0', 'lte:'.$maxPrice],
        ], [
            'nominal.required' => 'Nominal penawaran wajib diisi.',
            'nominal.numeric' => 'Nominal penawaran harus berupa angka.',
            'nominal.gt' => 'Nominal penawaran harus lebih besar dari Rp 0.',
            'nominal.lte' => 'Nominal penawaran tidak boleh melebihi harga produk (Rp '.number_format($maxPrice, 0, ',', '.').').',
        ]);

        $oldNominal = number_format((float) $bid->nominal, 0, ',', '.');
        $bid->update([
            'nominal' => $data['nominal'],
        ]);
        $newNominal = number_format((float) $bid->nominal, 0, ',', '.');

        /** @var User|null $buyer */
        $buyer = Auth::user();
        $buyerName = $buyer?->nama ?? 'Buyer';

        Notification::create([
            'user_id' => $product->seller_id,
            'trans_id' => null,
            'tipe_ntf' => 'bid',
            'judul' => 'Nominal Penawaran Diperbarui',
            'pesan' => "{$buyerName} mengubah penawaran untuk produk \"{$product->nama}\" dari Rp {$oldNominal} menjadi Rp {$newNominal}.",
            'is_read' => false,
        ]);

        return back()->with('success', "Nominal penawaran berhasil diperbarui menjadi Rp {$newNominal}.");
    }

    public function cancel(Bid $bid): RedirectResponse
    {
        abort_unless((int) $bid->buyer_id === (int) Auth::id(), 403);

        if ($bid->sts_bid !== 'pending') {
            return back()->with('error', 'Hanya penawaran berstatus pending yang dapat dibatalkan.');
        }

        $bid->loadMissing('product');
        $bid->update([
            'sts_bid' => 'cancelled',
        ]);

        /** @var User|null $buyer */
        $buyer = Auth::user();
        $buyerName = $buyer?->nama ?? 'Buyer';

        if ($bid->product) {
            Notification::create([
                'user_id' => $bid->product->seller_id,
                'trans_id' => null,
                'tipe_ntf' => 'bid',
                'judul' => 'Penawaran Dibatalkan',
                'pesan' => "{$buyerName} membatalkan penawaran untuk produk \"{$bid->product->nama}\".",
                'is_read' => false,
            ]);
        }

        return back()->with('success', 'Penawaran berhasil dibatalkan.');
    }

    public function accept(Bid $bid): RedirectResponse
    {
        $bid->loadMissing('product');
        abort_unless(
            $bid->product && (int) $bid->product->seller_id === (int) Auth::id(),
            403
        );

        /** @var array{ok: bool, message: string} $result */
        $result = DB::transaction(function () use ($bid): array {
            $lockedBid = Bid::query()
                ->where('bid_id', $bid->bid_id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedProduct = Product::query()
                ->where('prod_id', $lockedBid->prod_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedProduct->sts_prod !== 'active') {
                return [
                    'ok' => false,
                    'message' => 'Produk sudah terjual atau tidak lagi aktif.',
                ];
            }

            if ($lockedProduct->hasActiveTransaction()) {
                return [
                    'ok' => false,
                    'message' => 'Produk sedang dalam proses transaksi lain.',
                ];
            }

            if ($lockedBid->sts_bid !== 'pending') {
                return [
                    'ok' => false,
                    'message' => 'Hanya penawaran berstatus pending yang dapat diterima.',
                ];
            }

            $lockedBid->update(['sts_bid' => 'accepted']);

            $otherPendingBids = Bid::query()
                ->where('prod_id', $lockedProduct->prod_id)
                ->where('bid_id', '!=', $lockedBid->bid_id)
                ->where('sts_bid', 'pending')
                ->lockForUpdate()
                ->get();

            if ($otherPendingBids->isNotEmpty()) {
                Bid::query()
                    ->whereIn('bid_id', $otherPendingBids->pluck('bid_id'))
                    ->update(['sts_bid' => 'rejected']);
            }

            $noVa = $this->generateUniqueVa();
            $batasByr = now()->addHours(24);

            $transaction = Transaction::create([
                'bid_id' => $lockedBid->bid_id,
                'buyer_id' => $lockedBid->buyer_id,
                'seller_id' => $lockedProduct->seller_id,
                'no_va' => $noVa,
                'total_byr' => $lockedBid->nominal,
                'batas_byr' => $batasByr,
                'sts_trans' => 'unpaid',
                'wkt_trans' => null,
            ]);

            $formattedTotal = number_format((float) $lockedBid->nominal, 0, ',', '.');
            $formattedDeadline = $batasByr->format('d M Y H:i');

            Notification::create([
                'user_id' => $lockedBid->buyer_id,
                'trans_id' => $transaction->trans_id,
                'tipe_ntf' => 'payment',
                'judul' => 'Penawaran Diterima! Segera Bayar',
                'pesan' => "Selamat! Penawaran Anda sebesar Rp {$formattedTotal} untuk produk \"{$lockedProduct->nama}\" diterima. Silakan lakukan pembayaran ke Virtual Account {$noVa} sebelum {$formattedDeadline}.",
                'is_read' => false,
            ]);

            foreach ($otherPendingBids as $otherBid) {
                $otherNominal = number_format((float) $otherBid->nominal, 0, ',', '.');
                Notification::create([
                    'user_id' => $otherBid->buyer_id,
                    'trans_id' => null,
                    'tipe_ntf' => 'bid',
                    'judul' => 'Penawaran Belum Diterima',
                    'pesan' => "Penawaran Anda sebesar Rp {$otherNominal} untuk produk \"{$lockedProduct->nama}\" ditolak karena penjual telah menyetujui penawaran lain.",
                    'is_read' => false,
                ]);
            }

            return [
                'ok' => true,
                'message' => "Penawaran diterima (Deal)! Transaksi dibuat dengan VA {$noVa}. Status produk tetap aktif sampai transaksi selesai.",
            ];
        });

        if (! $result['ok']) {
            return back()->with('error', $result['message']);
        }

        return back()->with('success', $result['message']);
    }

    public function reject(Bid $bid): RedirectResponse
    {
        $bid->loadMissing('product');
        abort_unless(
            $bid->product && (int) $bid->product->seller_id === (int) Auth::id(),
            403
        );

        if ($bid->sts_bid !== 'pending') {
            return back()->with('error', 'Hanya penawaran berstatus pending yang dapat ditolak.');
        }

        $bid->update(['sts_bid' => 'rejected']);

        $formattedNominal = number_format((float) $bid->nominal, 0, ',', '.');
        Notification::create([
            'user_id' => $bid->buyer_id,
            'trans_id' => null,
            'tipe_ntf' => 'bid',
            'judul' => 'Penawaran Ditolak',
            'pesan' => "Penawaran Anda sebesar Rp {$formattedNominal} untuk produk \"{$bid->product->nama}\" ditolak oleh penjual.",
            'is_read' => false,
        ]);

        return back()->with('success', 'Penawaran berhasil ditolak dan notifikasi telah dikirim ke buyer.');
    }

    private function generateUniqueVa(): string
    {
        do {
            $va = '8800'.random_int(10000000, 99999999);
        } while (Transaction::query()->where('no_va', $va)->exists());

        return $va;
    }
}
