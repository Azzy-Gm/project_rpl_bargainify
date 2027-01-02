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

        $report->load(['transaction', 'pelapor', 'admin']);

        return view('admin.reports.show', compact('report'));
    }

    public function resolveReport(Request $request, Report $report): RedirectResponse
    {
        $this->authorizeAdmin();

        if (! in_array($report->sts_laporan, ['open', 'in_review'], true)) {
            return back()->with('error', 'Laporan ini sudah selesai diproses.');
        }

        $data = $request->validate([
            'sts_laporan' => ['required', 'in:resolved,rejected'],
            'kep_admin' => ['nullable', 'string', 'max:2000'],
        ]);

        $report->update([
            'sts_laporan' => $data['sts_laporan'],
            'kep_admin' => $data['kep_admin'] ?? null,
            'adm_id' => Auth::id(),
        ]);

        Notification::create([
            'user_id' => $report->pel_id,
            'trans_id' => $report->trans_id,
            'tipe_ntf' => 'report',
            'judul' => 'Keputusan Laporan Sengketa',
            'pesan' => "Laporan #{$report->rep_id} telah diputuskan dengan status {$data['sts_laporan']}.",
            'is_read' => false,
        ]);

        return back()->with('success', "Laporan #{$report->rep_id} berhasil diperbarui menjadi {$data['sts_laporan']}.");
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

        $transaction->update(['sts_trans' => 'completed']);

        return back()->with('success', "Transaksi #{$transaction->trans_id} berhasil diselesaikan.");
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
