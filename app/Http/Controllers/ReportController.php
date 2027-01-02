<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Models\Report;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReportController extends Controller
{
    /**
     * @var list<string>
     */
    private const CATEGORIES = [
        'Barang Tidak Sesuai Deskripsi',
        'Barang Rusak / Cacat',
        'Barang Belum Diterima',
        'Penjual Tidak Mengonfirmasi Jadwal Pengiriman',
        'Kendala Pembayaran / Refund',
        'Kendala Pengiriman',
        'Lainnya',
    ];

    public function create(Transaction $transaction): View
    {
        $this->authorizeParty($transaction);

        abort_unless(
            in_array($transaction->sts_trans, ['paid', 'completed'], true),
            403,
            'Laporan hanya dapat diajukan untuk transaksi yang sudah dibayar atau selesai.'
        );

        $transaction->load(['bid.product.images', 'buyer', 'seller', 'reports.pelapor']);
        $categories = self::CATEGORIES;

        return view('reports.create', compact('transaction', 'categories'));
    }

    public function store(Request $request, Transaction $transaction): RedirectResponse
    {
        $this->authorizeParty($transaction);

        if (! in_array($transaction->sts_trans, ['paid', 'completed'], true)) {
            return back()->with('error', 'Laporan hanya dapat diajukan untuk transaksi yang sudah dibayar atau selesai.');
        }

        $data = $request->validate([
            'kategori' => ['required', 'string', Rule::in(self::CATEGORIES)],
            'kronologi' => ['required', 'string', 'min:10', 'max:2000'],
            'bfoto_laporan' => ['nullable', 'array', 'max:5'],
            'bfoto_laporan.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'kategori.required' => 'Pilih kategori laporan.',
            'kategori.in' => 'Kategori laporan tidak valid.',
            'kronologi.required' => 'Deskripsi kronologi masalah wajib diisi.',
            'kronologi.min' => 'Kronologi minimal 10 karakter agar Admin dapat meninjau dengan jelas.',
            'bfoto_laporan.array' => 'Format unggahan bukti foto tidak valid.',
            'bfoto_laporan.max' => 'Maksimal 5 foto bukti laporan.',
            'bfoto_laporan.*.image' => 'Setiap bukti laporan harus berupa file gambar.',
            'bfoto_laporan.*.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WebP.',
            'bfoto_laporan.*.max' => 'Ukuran setiap foto maksimal 2 MB.',
        ]);

        $photoPaths = [];
        foreach ($request->file('bfoto_laporan', []) as $file) {
            $photoPaths[] = $file->store('reports', 'public');
        }

        $storedEvidence = $photoPaths !== [] ? json_encode(array_values($photoPaths)) : null;

        DB::transaction(function () use ($transaction, $data, $storedEvidence): void {
            $report = Report::create([
                'trans_id' => $transaction->trans_id,
                'pel_id' => Auth::id(),
                'adm_id' => null,
                'kategori' => $data['kategori'],
                'kronologi' => $data['kronologi'],
                'bfoto_laporan' => $storedEvidence,
                'sts_laporan' => 'open',
                'kep_admin' => null,
            ]);

            /** @var User|null $reporter */
            $reporter = Auth::user();
            $reporterName = $reporter?->nama ?? 'Pengguna';

            $adminIds = User::query()
                ->where('role', 'admin')
                ->pluck('user_id');

            foreach ($adminIds as $adminId) {
                Notification::create([
                    'user_id' => $adminId,
                    'trans_id' => $transaction->trans_id,
                    'tipe_ntf' => 'report',
                    'judul' => 'Laporan Sengketa Baru',
                    'pesan' => "{$reporterName} mengajukan laporan #{$report->rep_id} ({$data['kategori']}) pada transaksi #{$transaction->trans_id}.",
                    'is_read' => false,
                ]);
            }
        });

        return redirect()
            ->route('transactions.shipment', $transaction->trans_id)
            ->with('success', 'Laporan Anda berhasil dikirim dan sedang menunggu peninjauan Admin.');
    }

    private function authorizeParty(Transaction $transaction): void
    {
        abort_unless(
            in_array((int) Auth::id(), [(int) $transaction->buyer_id, (int) $transaction->seller_id], true),
            403
        );
    }
}
