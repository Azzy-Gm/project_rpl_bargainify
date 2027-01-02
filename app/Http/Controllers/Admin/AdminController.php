<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\Product;
use App\Models\Report;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class AdminController extends Controller
{
    private function authorizeAdmin(): void
    {
        abort_unless(Auth::user()?->role === 'admin', 403, 'Akses khusus admin.');
    }

    public function dashboard(): View
    {
        $this->authorizeAdmin();

        $reports = Report::query()
            ->latest('rep_id')
            ->paginate(10, ['*'], 'reports_page');

        $products = Product::query()
            ->latest('prod_id')
            ->paginate(10, ['*'], 'products_page');

        $users = User::query()
            ->latest('user_id')
            ->paginate(10, ['*'], 'users_page');

        $transactions = Transaction::query()
            ->latest('trans_id')
            ->paginate(10, ['*'], 'transactions_page');

        return view('admin.dashboard', compact('reports', 'products', 'users', 'transactions'));
    }

    public function showProduct(Product $product): View
    {
        $this->authorizeAdmin();

        $product->load(['seller', 'images']);

        return view('admin.products.show', compact('product'));
    }

    public function approveProduct(Product $product): RedirectResponse
    {
        $this->authorizeAdmin();

        if ($product->sts_prod !== 'draft') {
            return back()->with('error', 'Hanya produk berstatus draft yang dapat disetujui.');
        }

        $product->update(['sts_prod' => 'active']);

        Notification::create([
            'user_id' => $product->seller_id,
            'trans_id' => null,
            'tipe_ntf' => 'system',
            'judul' => 'Produk Disetujui',
            'pesan' => "Produk \"{$product->nama}\" telah disetujui admin dan sekarang aktif di katalog.",
            'is_read' => false,
        ]);

        return back()->with('success', 'Produk berhasil disetujui dan berstatus active.');
    }

    public function rejectProduct(Product $product): RedirectResponse
    {
        $this->authorizeAdmin();

        if ($product->sts_prod !== 'draft') {
            return back()->with('error', 'Hanya produk berstatus draft yang dapat ditolak.');
        }

        $product->update(['sts_prod' => 'rejected']);

        Notification::create([
            'user_id' => $product->seller_id,
            'trans_id' => null,
            'tipe_ntf' => 'system',
            'judul' => 'Produk Ditolak',
            'pesan' => "Produk \"{$product->nama}\" ditolak oleh admin.",
            'is_read' => false,
        ]);

        return back()->with('success', 'Produk telah ditolak (rejected).');
    }

    public function showReport(Report $report): View
    {
        $this->authorizeAdmin();

        if ($report->sts_laporan === 'open') {
            $report->update([
                'sts_laporan' => 'in_review',
                'adm_id' => Auth::id(),
            ]);
        }

        $report->load(['transaction.buyer', 'transaction.seller', 'transaction.bid.product', 'transaction.shipment', 'pelapor', 'admin']);

        return view('admin.reports.show', compact('report'));
    }

    public function resolveReport(Request $request, Report $report): RedirectResponse
    {
        $this->authorizeAdmin();

        if (! in_array($report->sts_laporan, ['open', 'in_review'], true)) {
            return back()->with('error', 'Laporan ini sudah selesai diproses.');
        }

        $data = $request->validate([
            'decision' => ['required', 'in:resolved_refund,resolved,rejected'],
            'kep_admin' => ['required', 'string', 'max:2000'],
        ], [
            'kep_admin.required' => 'Catatan keputusan Admin wajib diisi.',
        ]);

        /** @var array{ok: bool, message: string} $result */
        $result = DB::transaction(function () use ($report, $data): array {
            $lockedReport = Report::query()
                ->with(['transaction.bid.product', 'transaction.shipment'])
                ->where('rep_id', $report->rep_id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($lockedReport->sts_laporan, ['open', 'in_review'], true)) {
                return [
                    'ok' => false,
                    'message' => 'Laporan ini sudah selesai diproses.',
                ];
            }

            $transaction = $lockedReport->transaction;
            $productName = $transaction?->bid?->product?->nama ?? 'Produk';
            $decision = $data['decision'];

            if ($decision === 'resolved_refund') {
                $lockedReport->update([
                    'sts_laporan' => 'resolved',
                    'kep_admin' => $data['kep_admin'],
                    'adm_id' => Auth::id(),
                ]);

                if ($transaction) {
                    $transaction->update(['sts_trans' => 'refunded']);

                    $product = $transaction->bid?->product;
                    if ($product && $product->sts_prod !== 'active') {
                        $product->update(['sts_prod' => 'active']);
                    }

                    $shipment = $transaction->shipment;
                    if ($shipment && $shipment->sts_kirim === 'pending_approval') {
                        $shipment->update(['sts_kirim' => 'rejected']);
                    }

                    $isUnconfirmedSchedule = $lockedReport->kategori === 'Penjual Tidak Mengonfirmasi Jadwal Pengiriman';

                    Notification::create([
                        'user_id' => $transaction->buyer_id,
                        'trans_id' => $transaction->trans_id,
                        'tipe_ntf' => 'report',
                        'judul' => 'Laporan Diselesaikan — Dana Di-refund & Transaksi Dibatalkan',
                        'pesan' => $isUnconfirmedSchedule
                            ? "Laporan #{$lockedReport->rep_id} untuk \"{$productName}\" diselesaikan. Dana escrow telah di-refund kepada Anda dan transaksi dibatalkan karena jadwal pengiriman tidak dikonfirmasi penjual. Catatan Admin: {$data['kep_admin']}"
                            : "Laporan #{$lockedReport->rep_id} untuk \"{$productName}\" diselesaikan dengan pengembalian dana (refund) kepada Anda dan transaksi dibatalkan. Catatan Admin: {$data['kep_admin']}",
                        'is_read' => false,
                    ]);

                    Notification::create([
                        'user_id' => $transaction->seller_id,
                        'trans_id' => $transaction->trans_id,
                        'tipe_ntf' => 'report',
                        'judul' => 'Transaksi Dibatalkan — Refund ke Pembeli',
                        'pesan' => $isUnconfirmedSchedule
                            ? "Transaksi #{$transaction->trans_id} untuk \"{$productName}\" dibatalkan dan dana di-refund ke pembeli karena jadwal pengiriman tidak dikonfirmasi. Catatan Admin: {$data['kep_admin']}"
                            : "Laporan #{$lockedReport->rep_id} untuk \"{$productName}\" diputuskan refund ke pembeli dan transaksi dibatalkan. Catatan Admin: {$data['kep_admin']}",
                        'is_read' => false,
                    ]);
                }

                return [
                    'ok' => true,
                    'message' => "Laporan #{$lockedReport->rep_id} diselesaikan, transaksi #{$lockedReport->trans_id} di-refund, dan produk kembali aktif.",
                ];
            }

            if ($decision === 'resolved') {
                $lockedReport->update([
                    'sts_laporan' => 'resolved',
                    'kep_admin' => $data['kep_admin'],
                    'adm_id' => Auth::id(),
                ]);

                if ($transaction) {
                    Notification::create([
                        'user_id' => $transaction->buyer_id,
                        'trans_id' => $transaction->trans_id,
                        'tipe_ntf' => 'report',
                        'judul' => 'Laporan Sengketa Diselesaikan',
                        'pesan' => "Laporan #{$lockedReport->rep_id} untuk \"{$productName}\" telah diselesaikan oleh Admin. Catatan: {$data['kep_admin']}",
                        'is_read' => false,
                    ]);

                    Notification::create([
                        'user_id' => $transaction->seller_id,
                        'trans_id' => $transaction->trans_id,
                        'tipe_ntf' => 'report',
                        'judul' => 'Laporan Sengketa Diselesaikan',
                        'pesan' => "Laporan #{$lockedReport->rep_id} untuk \"{$productName}\" telah diselesaikan oleh Admin. Catatan: {$data['kep_admin']}",
                        'is_read' => false,
                    ]);
                }

                return [
                    'ok' => true,
                    'message' => "Laporan #{$lockedReport->rep_id} berhasil diselesaikan.",
                ];
            }

            $lockedReport->update([
                'sts_laporan' => 'rejected',
                'kep_admin' => $data['kep_admin'],
                'adm_id' => Auth::id(),
            ]);

            Notification::create([
                'user_id' => $lockedReport->pel_id,
                'trans_id' => $lockedReport->trans_id,
                'tipe_ntf' => 'report',
                'judul' => 'Laporan Sengketa Ditolak',
                'pesan' => "Laporan #{$lockedReport->rep_id} untuk \"{$productName}\" ditolak oleh Admin. Alasan: {$data['kep_admin']}",
                'is_read' => false,
            ]);

            return [
                'ok' => true,
                'message' => "Laporan #{$lockedReport->rep_id} ditolak. Transaksi tetap berjalan normal.",
            ];
        });

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function showTransaction(Transaction $transaction): View
    {
        $this->authorizeAdmin();

        $transaction->load(['bid', 'buyer', 'seller', 'shipment']);

        return view('admin.transactions.show', compact('transaction'));
    }

    public function completeTransaction(Transaction $transaction): RedirectResponse
    {
        $this->authorizeAdmin();

        if ($transaction->sts_trans !== 'paid') {
            return back()->with('error', 'Hanya transaksi berstatus paid yang dapat diselesaikan.');
        }

        $transaction->loadMissing('bid.product');
        $transaction->update(['sts_trans' => 'completed']);

        if ($transaction->bid?->product) {
            $transaction->bid->product->update(['sts_prod' => 'sold']);
        }

        return back()->with('success', "Transaksi #{$transaction->trans_id} berhasil diselesaikan dan produk ditandai terjual.");
    }

    public function showUser(User $user): View
    {
        $this->authorizeAdmin();

        $products = $user->products()->latest('prod_id')->get();
        $transactions = Transaction::query()
            ->where('buyer_id', $user->user_id)
            ->orWhere('seller_id', $user->user_id)
            ->latest('trans_id')
            ->get();

        return view('admin.users.show', compact('user', 'products', 'transactions'));
    }

    public function destroyUser(User $user): RedirectResponse
    {
        $this->authorizeAdmin();

        if ($user->user_id === Auth::id()) {
            return back()->with('error', 'Tidak dapat menghapus akun admin yang sedang login.');
        }

        $user->delete();

        return redirect(route('admin.dashboard').'#userList')
            ->with('success', 'Akun pengguna berhasil dihapus.');
    }

    public function editProfile(): View
    {
        $this->authorizeAdmin();

        $admin = Auth::user();

        return view('admin.profile.edit', compact('admin'));
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $this->authorizeAdmin();

        $admin = Auth::user();

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email,'.$admin->user_id.',user_id'],
            'telp' => ['required', 'string', 'max:20'],
            'alamat' => ['required', 'string', 'max:1000'],
            'fto_profile' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
        ]);

        $photoPath = $admin->fto_profile;
        if ($request->hasFile('fto_profile')) {
            if ($photoPath) {
                Storage::disk('public')->delete($photoPath);
            }
            $photoPath = $request->file('fto_profile')->store('profile', 'public');
        }

        $payload = [
            'nama' => $data['nama'],
            'email' => $data['email'],
            'telp' => $data['telp'],
            'alamat' => $data['alamat'],
            'fto_profile' => $photoPath,
        ];

        if (! empty($data['password'])) {
            $payload['password'] = Hash::make($data['password']);
        }

        $admin->update($payload);

        return back()->with('success', 'Profil admin berhasil diperbarui.');
    }

    public function notifications(): View
    {
        $this->authorizeAdmin();

        $notifications = Notification::query()
            ->where('user_id', Auth::id())
            ->orderByDesc('created_at')
            ->orderByDesc('ntf_id')
            ->paginate(15);

        $unreadCount = Notification::query()
            ->where('user_id', Auth::id())
            ->where('is_read', false)
            ->count();

        return view('admin.notifications.index', compact('notifications', 'unreadCount'));
    }

    public function readNotification(int $id): RedirectResponse
    {
        $this->authorizeAdmin();

        $notification = Notification::query()
            ->where('ntf_id', $id)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        $notification->update(['is_read' => true]);

        if ($notification->trans_id) {
            return redirect()->route('admin.transactions.show', $notification->trans_id);
        }

        return back()->with('success', 'Notifikasi ditandai sudah dibaca.');
    }

    public function readAllNotifications(): RedirectResponse
    {
        $this->authorizeAdmin();

        Notification::query()
            ->where('user_id', Auth::id())
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
