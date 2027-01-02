<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class MarketplaceController extends Controller
{
    private function currentUser(Request $request)
    {
        return $request->session()->get('user');
    }

    private function guard(Request $request)
    {
        if (! $this->currentUser($request) && ! Auth::check()) {
            return redirect()->route('login')->with('error', 'Silakan login atau daftar terlebih dahulu.');
        }

        if (! $this->currentUser($request) && Auth::check()) {
            $user = Auth::user();
            $request->session()->put('user', [
                'id' => $user->user_id,
                'name' => $user->nama,
                'email' => $user->email,
                'phone' => $user->telp,
                'address' => $user->alamat,
                'photo' => $user->fto_profile,
            ]);
        }

        return null;
    }

    private function getProduct(Request $request, int $id): array
    {
        $products = $request->session()->get('products', []);
        abort_unless(isset($products[$id]), 404);

        return $products[$id];
    }

    private function acceptedBid(Request $request, int $productId): ?array
    {
        foreach ($request->session()->get('bids', []) as $bid) {
            if ((int) $bid['product_id'] === $productId && $bid['status'] === 'accepted') {
                return $bid;
            }
        }

        return null;
    }

    public function register(Request $request)
    {
        return $this->currentUser($request) ? redirect()->route('home') : view('auth.register');
    }

    public function login(Request $request)
    {
        return $this->currentUser($request) ? redirect()->route('home') : view('auth.login');
    }

    public function storeRegister(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:150',
            'password' => 'required|string|min:6',
            'phone' => ['required', 'regex:/^[0-9+()\\- ]{8,20}$/'],
        ], [
            'phone.regex' => 'Nomor telepon harus berisi 8–20 karakter angka atau simbol telepon yang umum.',
            'password.min' => 'Password minimal 6 karakter.',
        ]);

        $accounts = $request->session()->get('demo_accounts', []);
        foreach ($accounts as $account) {
            if (strtolower($account['email']) === strtolower($data['email'])) {
                return back()->withErrors(['email' => 'Email sudah terdaftar di sesi demo ini.'])->withInput();
            }
        }

        $userId = 1;
        foreach ($accounts as $existingAccount) {
            $userId = max($userId, ((int) $existingAccount['id']) + 1);
        }
        $account = [
            'id' => $userId,
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'address' => '-',
            'password' => Hash::make($data['password']),
            'photo' => null,
        ];
        $accounts[$userId] = $account;

        $request->session()->put('demo_accounts', $accounts);
        $request->session()->put('user', $account);

        return redirect()->route('home')->with('success', 'Registrasi berhasil. Selamat datang!');
    }

    public function storeLogin(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $accounts = $request->session()->get('demo_accounts', []);
        foreach ($accounts as $account) {
            if (strtolower($account['email']) === strtolower($data['email']) && Hash::check($data['password'], $account['password'])) {
                $request->session()->put('user', $account);

                return redirect()->route('home');
            }
        }

        return back()->withErrors(['email' => 'Email atau password tidak cocok. Buat akun demo melalui menu Daftar terlebih dahulu.'])->withInput();
    }

    public function logout(Request $request)
    {
        // Hanya mengakhiri login; akun demo tetap ada di session agar bisa login kembali.
        $request->session()->forget(['user']);
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah logout.');
    }

    public function home(Request $request)
    {
        if ($redirect = $this->guard($request)) {
            return $redirect;
        }

        $hasSearchParam = $request->query->has('q');
        $keyword = trim((string) $request->query('q', ''));
        $isSearching = false;
        $searchError = null;

        if ($hasSearchParam && $keyword === '') {
            $searchError = 'Kata kunci produk tidak tersedia / tidak valid. Silakan masukkan kata kunci pencarian.';
            $products = Product::with(['images', 'seller'])
                ->whereIn('sts_prod', ['active', 'sold'])
                ->latest('prod_id')
                ->get();
        } elseif ($hasSearchParam && $keyword !== '') {
            $isSearching = true;
            $like = "%{$keyword}%";

            $products = Product::with(['images', 'seller'])
                ->where('sts_prod', 'active')
                ->where(function ($query) use ($like): void {
                    $query->where('nama', 'like', $like)
                        ->orWhere('deskripsi', 'like', $like)
                        ->orWhere('kategori', 'like', $like);
                })
                ->orderByRaw('CASE WHEN nama LIKE ? THEN 0 WHEN kategori LIKE ? THEN 1 ELSE 2 END', [$like, $like])
                ->orderByDesc('prod_id')
                ->get();
        } else {
            $products = Product::with(['images', 'seller'])
                ->whereIn('sts_prod', ['active', 'sold'])
                ->latest('prod_id')
                ->get();
        }

        return view('home', compact('products', 'keyword', 'isSearching', 'searchError'));
    }

    public function notifications(Request $request)
    {
        if ($redirect = $this->guard($request)) {
            return $redirect;
        }

        $items = Notification::query()
            ->where('user_id', Auth::id())
            ->orderByDesc('created_at')
            ->orderByDesc('ntf_id')
            ->get();

        $grouped = [];
        foreach ($items as $item) {
            $createdAt = $item->created_at ? Carbon::parse($item->created_at) : now();
            $group = $createdAt->isToday() ? 'Hari ini' : ($createdAt->isCurrentWeek() ? 'Minggu ini' : 'Sebelumnya');
            $grouped[$group][] = $item;
        }

        return view('notifikasi', ['grouped' => $grouped]);
    }

    public function readNotification(Request $request, int $id)
    {
        if ($redirect = $this->guard($request)) {
            return $redirect;
        }

        $notification = Notification::query()
            ->where('ntf_id', $id)
            ->where('user_id', Auth::id())
            ->first();

        if ($notification) {
            $notification->update(['is_read' => true]);

            if ($notification->trans_id && in_array($notification->tipe_ntf, ['payment', 'shipment'], true)) {
                $transaction = Transaction::find($notification->trans_id);
                if ($transaction) {
                    if ($notification->tipe_ntf === 'shipment') {
                        if (in_array((int) Auth::id(), [(int) $transaction->buyer_id, (int) $transaction->seller_id], true)) {
                            return redirect()->route('transactions.shipment', $transaction->trans_id);
                        }
                    } else {
                        if ((int) $transaction->buyer_id === (int) Auth::id()) {
                            return redirect()->route('transactions.payment', $transaction->trans_id);
                        }
                        if ((int) $transaction->seller_id === (int) Auth::id()) {
                            return redirect()->route('transactions.shipment', $transaction->trans_id);
                        }
                    }
                }
            }
        }

        return redirect()->route('notifications');
    }

    public function createProduct(Request $request)
    {
        if ($redirect = $this->guard($request)) {
            return $redirect;
        }

        return view('produk.tambah');
    }

    public function storeProduct(Request $request)
    {
        if ($redirect = $this->guard($request)) {
            return $redirect;
        }

        $data = $request->validate([
            'name' => 'required|string|max:100',
            'price' => 'required|integer|min:1',
            'min' => 'required|integer|min:1',
            'location' => 'required|string|max:100',
            'description' => 'required|string|max:1000',
            'foto' => 'nullable|array|max:5',
            'foto.*' => 'image|mimes:jpg,jpeg,png,webp|max:2048',
        ], [
            'required' => 'Semua data wajib diisi (foto boleh dikosongkan).',
            'foto.array' => 'Format unggahan foto tidak valid.',
            'foto.max' => 'Maksimal 5 foto per produk.',
            'foto.*.image' => 'Setiap file harus berupa gambar.',
            'foto.*.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WebP.',
            'foto.*.max' => 'Ukuran setiap foto maksimal 2 MB.',
        ]);

        if (Auth::check()) {
            $uploadedFiles = $request->file('foto', []);

            DB::transaction(function () use ($data, $request, $uploadedFiles): void {
                $dbProduct = Product::create([
                    'seller_id' => Auth::id(),
                    'nama' => $data['name'],
                    'deskripsi' => $data['description'],
                    'harga' => $data['price'],
                    'kondisi' => $request->input('kondisi', 'Baik'),
                    'kategori' => $request->input('kategori', 'Lainnya'),
                    'opsi_nego' => true,
                    'sts_prod' => 'draft',
                ]);

                $urutan = 1;
                foreach ($uploadedFiles as $file) {
                    $path = $file->store('products', 'public');
                    ProductImage::create([
                        'prod_id' => $dbProduct->prod_id,
                        'url_foto' => $path,
                        'urutan' => $urutan++,
                    ]);
                }

                foreach (User::where('role', 'admin')->pluck('user_id') as $adminId) {
                    Notification::create([
                        'user_id' => $adminId,
                        'trans_id' => null,
                        'tipe_ntf' => 'system',
                        'judul' => 'Produk Baru Menunggu Moderasi',
                        'pesan' => "Produk \"{$dbProduct->nama}\" menunggu persetujuan admin.",
                        'is_read' => false,
                    ]);
                }
            });
        }

        return redirect()->route('profile')->with('success', 'Produk berhasil ditambahkan dan menunggu persetujuan Admin.');
    }

    public function cancelOrder(Request $request, int $id)
    {
        if ($redirect = $this->guard($request)) {
            return $redirect;
        }
        $this->getProduct($request, $id);

        abort_if($request->session()->get('received_'.$id), 403, 'Pesanan yang sudah diterima tidak bisa dibatalkan.');

        $hasOrder = $request->session()->has('order_'.$id);
        $bids = $request->session()->get('bids', []);
        $hasBid = false;
        foreach ($bids as $key => $bid) {
            if ((int) $bid['product_id'] === $id && in_array($bid['status'], ['pending', 'accepted'], true)) {
                $bids[$key]['status'] = 'cancelled';
                $hasBid = true;
            }
        }
        abort_unless($hasOrder || $hasBid, 404, 'Tidak ada pesanan yang bisa dibatalkan.');
        $request->session()->put('bids', $bids);

        if ($hasOrder) {
            $products = $request->session()->get('products', []);
            $products[$id]['sold'] = false;
            $request->session()->put('products', $products);
            $request->session()->forget('order_'.$id);
        }

        $notifications = $request->session()->get('notifications', []);
        $notifications[] = [
            'id' => count($notifications) + 1,
            'type' => 'bid',
            'product_id' => $id,
            'name' => $this->currentUser($request)['name'],
            'text' => 'membatalkan pesanan produk Anda.',
            'time' => 'Baru saja',
            'created_at' => now()->toDateTimeString(),
            'read' => false,
        ];
        $request->session()->put('notifications', $notifications);

        return redirect()->route('product.detail', $id)->with('success', 'Pesanan berhasil dibatalkan.');
    }

    public function product(Request $request, int $id)
    {
        if ($redirect = $this->guard($request)) {
            return $redirect;
        }

        $product = $this->getProduct($request, $id);
        $isOwner = isset($product['seller']) && $product['seller'] === ($this->currentUser($request)['name'] ?? null);
        $role = $isOwner ? 'seller' : 'buyer';
        $order = $request->session()->get('order_'.$id);

        // Seller pemilik produk yang sudah dibayar langsung masuk ke jadwal pengiriman.
        if ($isOwner && $order) {
            return redirect()->route('shipping.schedule', $id);
        }

        $bids = array_values(array_filter(
            $request->session()->get('bids', []),
            fn ($bid) => (int) $bid['product_id'] === $id
        ));

        return view('produk.detail', compact('product', 'role', 'bids'));
    }

    public function bid(Request $request, int $id)
    {
        if ($redirect = $this->guard($request)) {
            return $redirect;
        }
        $product = $this->getProduct($request, $id);
        abort_if($product['sold'], 403, 'Produk sudah terjual.');

        return view('produk.tawar', compact('product'));
    }

    public function storeBid(Request $request, int $id)
    {
        if ($redirect = $this->guard($request)) {
            return $redirect;
        }

        $product = $this->getProduct($request, $id);
        abort_if($product['sold'], 403, 'Produk sudah terjual.');

        $amount = (int) preg_replace('/\\D+/', '', (string) $request->input('amount', ''));
        if ($amount < $product['min'] || $amount > $product['max']) {
            return back()->withErrors(['amount' => 'Harga penawaran harus berada dalam rentang seller.'])->withInput();
        }

        $bids = $request->session()->get('bids', []);
        $bidId = 1;
        foreach ($bids as $bid) {
            $bidId = max($bidId, ((int) $bid['id']) + 1);
        }

        $bids[$bidId] = [
            'id' => $bidId,
            'product_id' => $id,
            'amount' => $amount,
            'buyer' => $this->currentUser($request)['name'],
            'status' => 'pending',
        ];
        $request->session()->put('bids', $bids);

        $notifications = $request->session()->get('notifications', []);
        $notificationId = count($notifications) + 1;
        $notifications[] = [
            'id' => $notificationId,
            'type' => 'bid',
            'product_id' => $id,
            'bid_id' => $bidId,
            'name' => $this->currentUser($request)['name'],
            'text' => 'mengajukan penawaran Rp '.number_format($amount, 0, ',', '.').' untuk produk Anda.',
            'time' => 'Baru saja',
            'created_at' => now()->toDateTimeString(),
            'read' => false,
        ];
        $request->session()->put('notifications', $notifications);

        return redirect()->route('product.bid', $id)->with('bid_waiting', true);
    }

    public function decideBid(Request $request, int $id)
    {
        if ($redirect = $this->guard($request)) {
            return $redirect;
        }

        $decision = $request->input('decision');
        abort_unless(in_array($decision, ['accept', 'reject'], true), 422);

        $bids = $request->session()->get('bids', []);
        abort_unless(isset($bids[$id]), 404);
        $bids[$id]['status'] = $decision === 'accept' ? 'accepted' : 'rejected';
        $request->session()->put('bids', $bids);

        if ($decision === 'accept') {
            $notifications = $request->session()->get('notifications', []);
            $notifications[] = [
                'id' => count($notifications) + 1,
                'type' => 'payment',
                'product_id' => $bids[$id]['product_id'],
                'name' => $this->currentUser($request)['name'] ?? 'Seller',
                'text' => 'Seller telah menerima penawaran harga Anda, silahkan lanjutkan ke pembayaran produk.',
                'time' => 'Baru saja',
                'created_at' => now()->toDateTimeString(),
                'read' => false,
            ];
            $request->session()->put('notifications', $notifications);
        }

        return back()->with('success', $decision === 'accept'
            ? 'Penawaran diterima. Notifikasi pembayaran dikirim ke buyer.'
            : 'Penawaran ditolak.');
    }

    public function payment(Request $request, int $id)
    {
        if ($redirect = $this->guard($request)) {
            return $redirect;
        }
        $product = $this->getProduct($request, $id);
        $accepted = $this->acceptedBid($request, $id);
        abort_unless($accepted, 403, 'Pembayaran hanya tersedia setelah seller menerima penawaran.');
        abort_if($product['sold'], 403, 'Produk sudah dibayar.');

        return view('pembayaran', compact('product', 'accepted'));
    }

    public function storePayment(Request $request, int $id)
    {
        if ($redirect = $this->guard($request)) {
            return $redirect;
        }

        $request->validate([
            'delivery_date' => 'required|date|after:today',
            'address' => 'required|string|max:500',
            'payment_method' => 'required|in:qris',
        ], [
            'delivery_date.after' => 'Tanggal pengiriman minimal besok.',
            'address.required' => 'Alamat lengkap wajib diisi.',
        ]);

        $product = $this->getProduct($request, $id);
        abort_if($product['sold'], 403, 'Produk sudah terjual.');
        $accepted = $this->acceptedBid($request, $id);
        abort_unless($accepted, 403, 'Penawaran belum diterima seller.');

        $buyer = $this->currentUser($request);
        $buyer['address'] = $request->input('address');

        $orders = [
            'buyer' => $buyer,
            'address' => $request->input('address'),
            'delivery_date' => $request->input('delivery_date'),
            'price' => $accepted['amount'],
            'product_id' => $id,
        ];
        $request->session()->put('order_'.$id, $orders);

        $products = $request->session()->get('products', []);
        $products[$id]['sold'] = true;
        $request->session()->put('products', $products);

        return redirect()->route('shipping.tracking', $id)->with('success', 'Pembelian berhasil disimulasikan. Produk kini Sold Out.');
    }

    public function shippingSchedule(Request $request, int $id)
    {
        if ($redirect = $this->guard($request)) {
            return $redirect;
        }
        $order = $request->session()->get('order_'.$id);
        abort_unless($order, 404, 'Belum ada pesanan untuk produk ini.');
        $product = $this->getProduct($request, $id);

        return view('pengiriman.jadwal', compact('product', 'order'));
    }

    public function tracking(Request $request, int $id)
    {
        if ($redirect = $this->guard($request)) {
            return $redirect;
        }
        $order = $request->session()->get('order_'.$id);
        abort_unless($order, 404, 'Pesanan belum tersedia.');
        $product = $this->getProduct($request, $id);

        $delivery = Carbon::parse($order['delivery_date']);
        $timeline = [
            ['title' => 'Pesanan dibuat', 'date' => $delivery->copy()->subDays(2)->format('d M Y')],
            ['title' => 'Paket disiapkan penjual', 'date' => $delivery->copy()->subDay()->format('d M Y')],
            ['title' => 'Paket dalam perjalanan', 'date' => $delivery->copy()->format('d M Y')],
            ['title' => 'Pesanan sudah sampai', 'date' => $delivery->copy()->format('d M Y')],
        ];

        return view('pengiriman.tracking', compact('product', 'order', 'timeline'));
    }

    public function received(Request $request, int $id)
    {
        if ($redirect = $this->guard($request)) {
            return $redirect;
        }
        abort_unless($request->session()->has('order_'.$id), 404);
        $request->session()->put('received_'.$id, true);

        return back()->with('success', 'Pesanan ditandai sudah diterima.');
    }

    public function profile(Request $request)
    {
        if ($redirect = $this->guard($request)) {
            return $redirect;
        }

        $myProducts = Auth::check()
            ? Product::with('images')
                ->where('seller_id', Auth::id())
                ->latest('prod_id')
                ->get()
            : collect();

        $transactions = Auth::check()
            ? Transaction::with(['bid.product.images', 'buyer', 'seller', 'shipment'])
                ->where(function ($query): void {
                    $query->where('buyer_id', Auth::id())
                        ->orWhere('seller_id', Auth::id());
                })
                ->orderByDesc('created_at')
                ->orderByDesc('trans_id')
                ->get()
            : collect();

        return view('profil', compact('myProducts', 'transactions'));
    }

    public function showMyProduct(Product $product)
    {
        abort_unless((int) $product->seller_id === (int) Auth::id(), 403);

        $product->load(['images', 'seller']);

        return view('produk.my-show', compact('product'));
    }

    public function editProduct(Product $product)
    {
        abort_unless((int) $product->seller_id === (int) Auth::id(), 403);
        abort_if($product->sts_prod === 'sold', 403, 'Produk yang sudah terjual tidak dapat diedit.');

        $product->load('images');

        return view('produk.edit', compact('product'));
    }

    public function updateProduct(Request $request, Product $product)
    {
        abort_unless((int) $product->seller_id === (int) Auth::id(), 403);
        abort_if($product->sts_prod === 'sold', 403, 'Produk yang sudah terjual tidak dapat diedit.');

        $data = $request->validate([
            'nama' => 'required|string|max:150',
            'harga' => 'required|numeric|min:1',
            'kondisi' => 'required|string|max:50',
            'kategori' => 'required|string|max:100',
            'deskripsi' => 'required|string|max:2000',
            'opsi_nego' => 'nullable|boolean',
            'foto' => 'nullable|array|max:5',
            'foto.*' => 'image|mimes:jpg,jpeg,png,webp|max:2048',
        ], [
            'foto.array' => 'Format unggahan foto tidak valid.',
            'foto.max' => 'Maksimal 5 foto yang dapat diunggah sekaligus.',
            'foto.*.image' => 'Setiap file harus berupa gambar.',
            'foto.*.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WebP.',
            'foto.*.max' => 'Ukuran setiap foto maksimal 2 MB.',
        ]);

        $newFiles = $request->file('foto', []);
        $existingCount = $product->images()->count();

        if (($existingCount + count($newFiles)) > 5) {
            $remaining = max(0, 5 - $existingCount);

            return back()
                ->withErrors(['foto' => "Total foto produk maksimal 5. Saat ini sudah ada {$existingCount} foto, Anda hanya dapat menambah maksimal {$remaining} foto baru (atau hapus foto lama terlebih dahulu)."])
                ->withInput();
        }

        DB::transaction(function () use ($product, $data, $request, $newFiles): void {
            $product->update([
                'nama' => $data['nama'],
                'harga' => $data['harga'],
                'kondisi' => $data['kondisi'],
                'kategori' => $data['kategori'],
                'deskripsi' => $data['deskripsi'],
                'opsi_nego' => $request->boolean('opsi_nego'),
                'sts_prod' => 'draft',
            ]);

            $existingImages = $product->images()->orderBy('urutan')->orderBy('img_id')->get();
            $nextUrutan = 1;
            foreach ($existingImages as $img) {
                if ((int) $img->urutan !== $nextUrutan) {
                    $img->update(['urutan' => $nextUrutan]);
                }
                $nextUrutan++;
            }

            foreach ($newFiles as $file) {
                $path = $file->store('products', 'public');
                ProductImage::create([
                    'prod_id' => $product->prod_id,
                    'url_foto' => $path,
                    'urutan' => $nextUrutan++,
                ]);
            }

            foreach (User::where('role', 'admin')->pluck('user_id') as $adminId) {
                Notification::create([
                    'user_id' => $adminId,
                    'trans_id' => null,
                    'tipe_ntf' => 'system',
                    'judul' => 'Perubahan Produk Menunggu Moderasi',
                    'pesan' => "Produk \"{$product->nama}\" diperbarui oleh pemilik dan menunggu persetujuan ulang.",
                    'is_read' => false,
                ]);
            }
        });

        return redirect()->route('profile')->with('success', 'Perubahan produk telah disimpan dan menunggu persetujuan Admin.');
    }

    public function destroyProductImage(Product $product, ProductImage $image)
    {
        abort_unless((int) $product->seller_id === (int) Auth::id(), 403);
        abort_unless((int) $image->prod_id === (int) $product->prod_id, 404);
        abort_if($product->sts_prod === 'sold', 403, 'Foto produk yang sudah terjual tidak dapat dihapus.');

        DB::transaction(function () use ($product, $image): void {
            $path = (string) $image->url_foto;
            if ($path !== '') {
                if (str_starts_with($path, 'uploads/')) {
                    $fullPath = public_path($path);
                    if (is_file($fullPath)) {
                        @unlink($fullPath);
                    }
                } else {
                    $normalized = ltrim((string) preg_replace('#^/?storage/#', '', $path), '/');
                    Storage::disk('public')->delete($normalized);
                }
            }

            $image->delete();

            $remaining = $product->images()->orderBy('urutan')->orderBy('img_id')->get();
            $urutan = 1;
            foreach ($remaining as $item) {
                if ((int) $item->urutan !== $urutan) {
                    $item->update(['urutan' => $urutan]);
                }
                $urutan++;
            }
        });

        return back()->with('success', 'Foto produk berhasil dihapus dan urutan foto telah dirapikan.');
    }

    public function destroyProduct(Product $product)
    {
        abort_unless((int) $product->seller_id === (int) Auth::id(), 403);
        abort_if($product->sts_prod === 'sold', 403, 'Produk yang sudah terjual tidak dapat dihapus.');

        $product->delete();

        return redirect()->route('profile')->with('success', 'Produk berhasil dihapus.');
    }

    public function updateProfile(Request $request)
    {
        if ($redirect = $this->guard($request)) {
            return $redirect;
        }

        $dbUser = Auth::user();

        $data = $request->validate([
            'name' => 'required|string|max:100',
            'phone' => ['required', 'regex:/^[0-9+()\\- ]{8,20}$/'],
            'email' => 'required|email|max:150|unique:users,email,'.$dbUser->user_id.',user_id',
            'address' => 'required|string|max:500',
            'new_password' => 'nullable|string|min:6',
            'photo' => 'nullable|image|max:2048',
        ]);

        $photo = $dbUser->fto_profile;
        if ($request->hasFile('photo')) {
            if ($photo) {
                Storage::disk('public')->delete($photo);
            }
            $photo = $request->file('photo')->store('profile', 'public');
        }

        $payload = [
            'nama' => $data['name'],
            'telp' => $data['phone'],
            'email' => $data['email'],
            'alamat' => $data['address'],
            'fto_profile' => $photo,
        ];

        if (! empty($data['new_password'])) {
            $payload['password'] = Hash::make($data['new_password']);
        }

        $dbUser->update($payload);

        $request->session()->put('user', [
            'id' => $dbUser->user_id,
            'name' => $dbUser->nama,
            'email' => $dbUser->email,
            'phone' => $dbUser->telp,
            'address' => $dbUser->alamat,
            'photo' => $dbUser->fto_profile,
        ]);

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    public function deleteAccount(Request $request)
    {
        if ($redirect = $this->guard($request)) {
            return $redirect;
        }
        $request->validate(['confirm_password' => 'required|string']);

        $dbUser = Auth::user();
        if (! $dbUser || ! Hash::check($request->input('confirm_password'), $dbUser->password)) {
            return back()->withErrors(['confirm_password' => 'Password tidak cocok. Akun tidak dihapus.']);
        }

        Auth::logout();
        $dbUser->delete();
        $request->session()->forget(['user']);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('register')->with('success', 'Akun berhasil dihapus.');
    }
}
