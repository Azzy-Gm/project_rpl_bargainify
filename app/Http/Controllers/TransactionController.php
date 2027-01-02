<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function payment(Transaction $transaction): View
    {
        abort_unless((int) $transaction->buyer_id === (int) Auth::id(), 403);

        $timedOut = false;

        DB::transaction(function () use ($transaction, &$timedOut): void {
            $lockedTransaction = Transaction::query()
                ->where('trans_id', $transaction->trans_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedTransaction->sts_trans === 'unpaid' && blank($lockedTransaction->no_va)) {
                $lockedTransaction->no_va = $this->generateUniqueVa();
                $lockedTransaction->save();
            }

            if (
                $lockedTransaction->sts_trans === 'unpaid'
                && $lockedTransaction->batas_byr !== null
                && now()->greaterThan($lockedTransaction->batas_byr)
            ) {
                $lockedTransaction->update(['sts_trans' => 'cancelled']);
                $timedOut = true;
            }
        });

        $transaction->refresh();
        $transaction->load(['bid.product.images', 'bid.product.seller', 'buyer', 'seller']);

        if ($timedOut) {
            session()->flash('error', 'Tenggat waktu pembayaran telah habis, transaksi otomatis dibatalkan.');
        }

        return view('pembayaran', compact('transaction'));
    }

    public function pay(Request $request, Transaction $transaction): RedirectResponse
    {
        abort_unless((int) $transaction->buyer_id === (int) Auth::id(), 403);

        $data = $request->validate([
            'nominal_bayar' => ['required', 'numeric', 'min:0'],
        ], [
            'nominal_bayar.required' => 'Nominal pembayaran wajib diisi.',
            'nominal_bayar.numeric' => 'Nominal pembayaran harus berupa angka.',
            'nominal_bayar.min' => 'Nominal pembayaran tidak boleh bernilai negatif.',
        ]);

        $nominalBayar = (float) $data['nominal_bayar'];

        /** @var array{type: string, message: string, redirect: string} $result */
        $result = DB::transaction(function () use ($transaction, $nominalBayar): array {
            $lockedTransaction = Transaction::query()
                ->with(['bid.product'])
                ->where('trans_id', $transaction->trans_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedTransaction->sts_trans !== 'unpaid') {
                return [
                    'type' => 'error',
                    'message' => 'Transaksi ini sudah diproses dan tidak dapat dibayar lagi.',
                    'redirect' => route('transactions.payment', $lockedTransaction->trans_id),
                ];
            }

            if (
                $lockedTransaction->batas_byr !== null
                && now()->greaterThan($lockedTransaction->batas_byr)
            ) {
                $lockedTransaction->update(['sts_trans' => 'cancelled']);

                return [
                    'type' => 'error',
                    'message' => 'Tenggat waktu pembayaran telah habis, transaksi otomatis dibatalkan.',
                    'redirect' => route('transactions.payment', $lockedTransaction->trans_id),
                ];
            }

            $totalByr = (float) $lockedTransaction->total_byr;
            $productName = $lockedTransaction->bid?->product?->nama ?? 'Produk';
            $formattedTotal = number_format($totalByr, 0, ',', '.');
            $formattedPaid = number_format($nominalBayar, 0, ',', '.');

            if (abs($nominalBayar - $totalByr) < 0.01) {
                $lockedTransaction->update([
                    'sts_trans' => 'paid',
                    'wkt_trans' => now(),
                ]);

                Notification::create([
                    'user_id' => $lockedTransaction->seller_id,
                    'trans_id' => $lockedTransaction->trans_id,
                    'tipe_ntf' => 'payment',
                    'judul' => 'Pembayaran Berhasil',
                    'pesan' => "Dana escrow sebesar Rp {$formattedTotal} untuk produk \"{$productName}\" telah diterima. Silakan pantau pengiriman.",
                    'is_read' => false,
                ]);

                return [
                    'type' => 'success',
                    'message' => 'Pembayaran berhasil diverifikasi.',
                    'redirect' => route('transactions.shipment', $lockedTransaction->trans_id),
                ];
            }

            if ($nominalBayar > 0) {
                $lockedTransaction->update([
                    'sts_trans' => 'refunded',
                ]);

                Notification::create([
                    'user_id' => $lockedTransaction->buyer_id,
                    'trans_id' => $lockedTransaction->trans_id,
                    'tipe_ntf' => 'payment',
                    'judul' => 'Dana Dikembalikan (Refund)',
                    'pesan' => "Pembayaran sebesar Rp {$formattedPaid} untuk produk \"{$productName}\" tidak sesuai dengan total tagihan Rp {$formattedTotal}. Dana telah dikembalikan ke akun Anda.",
                    'is_read' => false,
                ]);

                return [
                    'type' => 'error',
                    'message' => "Pembayaran gagal / nominal tidak valid. Dana sebesar Rp {$formattedPaid} telah dikembalikan (refund) kepada Anda.",
                    'redirect' => route('transactions.payment', $lockedTransaction->trans_id),
                ];
            }

            return [
                'type' => 'error',
                'message' => 'Pembayaran gagal / nominal tidak valid.',
                'redirect' => route('transactions.payment', $lockedTransaction->trans_id),
            ];
        });

        return redirect($result['redirect'])->with($result['type'], $result['message']);
    }

    public function cancel(Transaction $transaction): RedirectResponse
    {
        abort_unless((int) $transaction->buyer_id === (int) Auth::id(), 403);

        /** @var array{type: string, message: string} $result */
        $result = DB::transaction(function () use ($transaction): array {
            $lockedTransaction = Transaction::query()
                ->with(['bid.product'])
                ->where('trans_id', $transaction->trans_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedTransaction->sts_trans !== 'unpaid') {
                return [
                    'type' => 'error',
                    'message' => 'Hanya transaksi berstatus belum dibayar (unpaid) yang dapat dibatalkan.',
                ];
            }

            if (
                $lockedTransaction->batas_byr !== null
                && now()->greaterThan($lockedTransaction->batas_byr)
            ) {
                $lockedTransaction->update(['sts_trans' => 'cancelled']);

                return [
                    'type' => 'error',
                    'message' => 'Tenggat waktu pembayaran telah habis, transaksi otomatis dibatalkan.',
                ];
            }

            $lockedTransaction->update(['sts_trans' => 'cancelled']);

            /** @var User|null $buyer */
            $buyer = Auth::user();
            $buyerName = $buyer?->nama ?? 'Buyer';
            $productName = $lockedTransaction->bid?->product?->nama ?? 'Produk';

            Notification::create([
                'user_id' => $lockedTransaction->seller_id,
                'trans_id' => $lockedTransaction->trans_id,
                'tipe_ntf' => 'payment',
                'judul' => 'Transaksi Dibatalkan Pembeli',
                'pesan' => "{$buyerName} telah membatalkan transaksi untuk produk \"{$productName}\".",
                'is_read' => false,
            ]);

            return [
                'type' => 'success',
                'message' => 'Anda telah membatalkan transaksi.',
            ];
        });

        return redirect()
            ->route('transactions.payment', $transaction->trans_id)
            ->with($result['type'], $result['message']);
    }

    private function generateUniqueVa(): string
    {
        do {
            $va = '8800'.random_int(10000000, 99999999);
        } while (Transaction::query()->where('no_va', $va)->exists());

        return $va;
    }
}
