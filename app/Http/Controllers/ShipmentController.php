<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Models\Product;
use App\Models\Shipment;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ShipmentController extends Controller
{
    /**
     * @var list<string>
     */
    private const COURIERS = [
        'GoSend Same Day',
        'GrabExpress Same Day',
    ];

    public function show(Transaction $transaction): View|RedirectResponse
    {
        $isBuyer = (int) $transaction->buyer_id === (int) Auth::id();
        $isSeller = (int) $transaction->seller_id === (int) Auth::id();

        abort_unless($isBuyer || $isSeller, 403);

        if (! in_array($transaction->sts_trans, ['paid', 'completed'], true)) {
            if ($isBuyer) {
                return redirect()
                    ->route('transactions.payment', $transaction->trans_id)
                    ->with('error', 'Halaman pengiriman hanya tersedia setelah pembayaran berhasil.');
            }

            abort(403, 'Halaman pengiriman hanya tersedia setelah transaksi dibayar.');
        }

        $transaction->load(['bid.product.images', 'buyer', 'seller', 'shipment', 'reports']);

        $shipment = $transaction->shipment;
        $couriers = self::COURIERS;

        return view('pengiriman.tracking', compact('transaction', 'shipment', 'isBuyer', 'isSeller', 'couriers'));
    }

    public function schedule(Request $request, Transaction $transaction): RedirectResponse
    {
        abort_unless((int) $transaction->buyer_id === (int) Auth::id(), 403);

        if ($transaction->sts_trans !== 'paid') {
            return back()->with('error', 'Penjadwalan pengiriman hanya tersedia untuk transaksi berstatus paid.');
        }

        $minDateTime = now()->addDay()->startOfDay();

        $data = $request->validate([
            'ekspedisi' => ['required', 'string', Rule::in(self::COURIERS)],
            'alm_tujuan' => ['required', 'string', 'max:1000'],
            'jadwal_kirim' => ['required', 'date', 'after_or_equal:'.$minDateTime->toDateTimeString()],
        ], [
            'ekspedisi.required' => 'Pilih ekspedisi Same Day.',
            'ekspedisi.in' => 'Ekspedisi harus GoSend Same Day atau GrabExpress Same Day.',
            'alm_tujuan.required' => 'Alamat tujuan pengiriman wajib diisi.',
            'jadwal_kirim.required' => 'Jadwal pengiriman wajib diisi.',
            'jadwal_kirim.date' => 'Format jadwal pengiriman tidak valid.',
            'jadwal_kirim.after_or_equal' => 'Jadwal pengiriman minimal H+1 (besok) dan tidak boleh hari ini atau tanggal lampau.',
        ]);

        /** @var array{ok: bool, message: string} $result */
        $result = DB::transaction(function () use ($transaction, $data): array {
            $lockedTransaction = Transaction::query()
                ->with(['bid.product', 'shipment'])
                ->where('trans_id', $transaction->trans_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedTransaction->sts_trans !== 'paid') {
                return [
                    'ok' => false,
                    'message' => 'Transaksi ini tidak lagi berstatus paid.',
                ];
            }

            if ($lockedTransaction->shipment && $lockedTransaction->shipment->sts_kirim !== 'rejected') {
                return [
                    'ok' => false,
                    'message' => 'Jadwal pengiriman sudah diajukan dan tidak dapat diubah saat ini.',
                ];
            }

            $jadwal = Carbon::parse($data['jadwal_kirim']);

            if ($lockedTransaction->shipment) {
                $lockedTransaction->shipment->update([
                    'ekspedisi' => $data['ekspedisi'],
                    'alm_tujuan' => $data['alm_tujuan'],
                    'jadwal_kirim' => $jadwal,
                    'sts_kirim' => 'pending_approval',
                    'batas_waktu' => $jadwal->copy()->endOfDay(),
                ]);
            } else {
                Shipment::create([
                    'trans_id' => $lockedTransaction->trans_id,
                    'ekspedisi' => $data['ekspedisi'],
                    'alm_tujuan' => $data['alm_tujuan'],
                    'jadwal_kirim' => $jadwal,
                    'sts_kirim' => 'pending_approval',
                    'batas_waktu' => $jadwal->copy()->endOfDay(),
                ]);
            }

            /** @var User|null $buyer */
            $buyer = Auth::user();
            $buyerName = $buyer?->nama ?? 'Buyer';
            $productName = $lockedTransaction->bid?->product?->nama ?? 'Produk';

            Notification::create([
                'user_id' => $lockedTransaction->seller_id,
                'trans_id' => $lockedTransaction->trans_id,
                'tipe_ntf' => 'shipment',
                'judul' => 'Jadwal Pengiriman Baru',
                'pesan' => "{$buyerName} mengajukan pengiriman {$data['ekspedisi']} pada {$jadwal->format('d M Y H:i')} untuk produk \"{$productName}\". Silakan tinjau dan konfirmasi.",
                'is_read' => false,
            ]);

            return [
                'ok' => true,
                'message' => 'Jadwal pengiriman berhasil diajukan dan sedang menunggu persetujuan Seller.',
            ];
        });

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function approve(Transaction $transaction): RedirectResponse
    {
        abort_unless((int) $transaction->seller_id === (int) Auth::id(), 403);

        /** @var array{ok: bool, message: string} $result */
        $result = DB::transaction(function () use ($transaction): array {
            $lockedTransaction = Transaction::query()
                ->with(['bid.product', 'shipment'])
                ->where('trans_id', $transaction->trans_id)
                ->lockForUpdate()
                ->firstOrFail();

            $shipment = $lockedTransaction->shipment;

            if (! $shipment || $shipment->sts_kirim !== 'pending_approval') {
                return [
                    'ok' => false,
                    'message' => 'Jadwal pengiriman tidak berada dalam status menunggu persetujuan.',
                ];
            }

            $shipment->update(['sts_kirim' => 'scheduled']);

            $productName = $lockedTransaction->bid?->product?->nama ?? 'Produk';

            Notification::create([
                'user_id' => $lockedTransaction->buyer_id,
                'trans_id' => $lockedTransaction->trans_id,
                'tipe_ntf' => 'shipment',
                'judul' => 'Jadwal Pengiriman Disetujui',
                'pesan' => "Penjual telah menyetujui jadwal pengiriman {$shipment->ekspedisi} ({$shipment->jadwal_kirim->format('d M Y H:i')}) untuk produk \"{$productName}\".",
                'is_read' => false,
            ]);

            return [
                'ok' => true,
                'message' => 'Jadwal pengiriman disetujui. Silakan serahkan paket ke kurir sesuai jadwal.',
            ];
        });

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function reject(Transaction $transaction): RedirectResponse
    {
        abort_unless((int) $transaction->seller_id === (int) Auth::id(), 403);

        /** @var array{ok: bool, message: string} $result */
        $result = DB::transaction(function () use ($transaction): array {
            $lockedTransaction = Transaction::query()
                ->with(['bid.product', 'shipment'])
                ->where('trans_id', $transaction->trans_id)
                ->lockForUpdate()
                ->firstOrFail();

            $shipment = $lockedTransaction->shipment;

            if (! $shipment || $shipment->sts_kirim !== 'pending_approval') {
                return [
                    'ok' => false,
                    'message' => 'Jadwal pengiriman tidak berada dalam status menunggu persetujuan.',
                ];
            }

            $shipment->update(['sts_kirim' => 'rejected']);

            $productName = $lockedTransaction->bid?->product?->nama ?? 'Produk';

            Notification::create([
                'user_id' => $lockedTransaction->buyer_id,
                'trans_id' => $lockedTransaction->trans_id,
                'tipe_ntf' => 'shipment',
                'judul' => 'Jadwal Pengiriman Ditolak',
                'pesan' => "Penjual menolak jadwal pengiriman untuk produk \"{$productName}\". Silakan ajukan jadwal pengiriman ulang.",
                'is_read' => false,
            ]);

            return [
                'ok' => true,
                'message' => 'Jadwal pengiriman ditolak. Pembeli telah diberi notifikasi untuk menjadwalkan ulang.',
            ];
        });

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function updateStatus(Request $request, Transaction $transaction): RedirectResponse
    {
        abort_unless((int) $transaction->seller_id === (int) Auth::id(), 403);

        $data = $request->validate([
            'sts_kirim' => ['required', 'string', Rule::in(['in_transit', 'delivered'])],
        ]);

        /** @var array{ok: bool, message: string} $result */
        $result = DB::transaction(function () use ($transaction, $data): array {
            $lockedTransaction = Transaction::query()
                ->with(['bid.product', 'shipment'])
                ->where('trans_id', $transaction->trans_id)
                ->lockForUpdate()
                ->firstOrFail();

            $shipment = $lockedTransaction->shipment;

            if (! $shipment) {
                return [
                    'ok' => false,
                    'message' => 'Data pengiriman belum tersedia.',
                ];
            }

            $targetStatus = $data['sts_kirim'];
            $expectedCurrent = $targetStatus === 'in_transit' ? 'scheduled' : 'in_transit';

            if ($shipment->sts_kirim !== $expectedCurrent) {
                return [
                    'ok' => false,
                    'message' => 'Urutan perubahan status pengiriman tidak valid.',
                ];
            }

            $shipment->update(['sts_kirim' => $targetStatus]);

            $productName = $lockedTransaction->bid?->product?->nama ?? 'Produk';

            if ($targetStatus === 'in_transit') {
                Notification::create([
                    'user_id' => $lockedTransaction->buyer_id,
                    'trans_id' => $lockedTransaction->trans_id,
                    'tipe_ntf' => 'shipment',
                    'judul' => 'Pesanan Dalam Pengiriman',
                    'pesan' => "Pesanan \"{$productName}\" telah diserahkan ke kurir {$shipment->ekspedisi} dan sedang dalam perjalanan.",
                    'is_read' => false,
                ]);

                return [
                    'ok' => true,
                    'message' => 'Status pengiriman diperbarui menjadi Dalam Pengiriman.',
                ];
            }

            Notification::create([
                'user_id' => $lockedTransaction->buyer_id,
                'trans_id' => $lockedTransaction->trans_id,
                'tipe_ntf' => 'shipment',
                'judul' => 'Pesanan Telah Tiba',
                'pesan' => "Pesanan \"{$productName}\" telah tiba di tujuan. Silakan unggah foto bukti penerimaan dan konfirmasi Pesanan Selesai.",
                'is_read' => false,
            ]);

            return [
                'ok' => true,
                'message' => 'Status pengiriman diperbarui menjadi Tiba di Tujuan.',
            ];
        });

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function complete(Request $request, Transaction $transaction): RedirectResponse
    {
        abort_unless((int) $transaction->buyer_id === (int) Auth::id(), 403);

        $request->validate([
            'bfoto_buy' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'bfoto_buy.required' => 'Foto bukti penerimaan barang wajib diunggah.',
            'bfoto_buy.image' => 'Bukti penerimaan harus berupa file gambar.',
            'bfoto_buy.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WebP.',
            'bfoto_buy.max' => 'Ukuran foto maksimal 2 MB.',
        ]);

        $file = $request->file('bfoto_buy');
        $uploadDir = public_path('uploads/bukti');
        if (! is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        $filename = $file->hashName();
        $file->move($uploadDir, $filename);
        $photoPath = 'uploads/bukti/'.$filename;

        /** @var array{ok: bool, message: string} $result */
        $result = DB::transaction(function () use ($transaction, $photoPath): array {
            $lockedTransaction = Transaction::query()
                ->with(['bid.product', 'shipment'])
                ->where('trans_id', $transaction->trans_id)
                ->lockForUpdate()
                ->firstOrFail();

            $shipment = $lockedTransaction->shipment;

            if ($lockedTransaction->sts_trans !== 'paid') {
                return [
                    'ok' => false,
                    'message' => 'Transaksi ini tidak dalam status paid.',
                ];
            }

            if (! $shipment || $shipment->sts_kirim !== 'delivered') {
                return [
                    'ok' => false,
                    'message' => 'Konfirmasi selesai hanya dapat dilakukan setelah pesanan tiba di tujuan.',
                ];
            }

            $shipment->update(['bfoto_buy' => $photoPath]);
            $lockedTransaction->update(['sts_trans' => 'completed']);

            $product = $lockedTransaction->bid?->product;
            if ($product instanceof Product) {
                $product->update(['sts_prod' => 'sold']);
            }

            $productName = $product?->nama ?? 'Produk';
            $formattedTotal = number_format((float) $lockedTransaction->total_byr, 0, ',', '.');

            Notification::create([
                'user_id' => $lockedTransaction->seller_id,
                'trans_id' => $lockedTransaction->trans_id,
                'tipe_ntf' => 'payment',
                'judul' => 'Dana Telah Diteruskan',
                'pesan' => "Pembeli telah mengonfirmasi penerimaan produk \"{$productName}\". Dana escrow sebesar Rp {$formattedTotal} telah diteruskan kepada Anda.",
                'is_read' => false,
            ]);

            return [
                'ok' => true,
                'message' => 'Pesanan selesai! Bukti penerimaan tersimpan dan dana telah diteruskan kepada penjual.',
            ];
        });

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }
}
