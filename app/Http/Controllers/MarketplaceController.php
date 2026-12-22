<?php

namespace App\Http\Controllers;

use App\Support\DummyData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Carbon;

class MarketplaceController extends Controller
{
    private function currentUser(Request $request)
    {
        return $request->session()->get('user');
    }

    private function guard(Request $request)
    {
        if (!$this->currentUser($request)) {
            return redirect()->route('login')->with('error', 'Silakan login atau daftar terlebih dahulu.');
        }

        DummyData::seedSession($request->session());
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
        foreach ($accounts as $existingAccount) $userId = max($userId, ((int) $existingAccount['id']) + 1);
        $account = [
            'id' => $userId,
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'address' => '[Dummy] Alamat belum diisi',
            'password' => Hash::make($data['password']),
            'photo' => null,
        ];
        $accounts[$userId] = $account;

        // Akun demo disimpan di session agar masih bisa dipakai login setelah logout.
        $request->session()->put('demo_accounts', $accounts);
        $request->session()->put('user', $account);
        $request->session()->put('role', 'buyer');
        DummyData::seedSession($request->session());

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
                $request->session()->put('role', $request->session()->get('role', 'buyer'));
                DummyData::seedSession($request->session());
                return redirect()->route('home');
            }
        }

        return back()->withErrors(['email' => 'Email atau password tidak cocok. Buat akun demo melalui menu Daftar terlebih dahulu.'])->withInput();
    }

    public function logout(Request $request)
    {
        // Hanya mengakhiri login; akun demo tetap ada di session agar bisa login kembali.
        $request->session()->forget(['user', 'role']);
        $request->session()->regenerateToken();
        return redirect()->route('login')->with('success', 'Anda telah logout.');
    }

    public function home(Request $request)
    {
        if ($redirect = $this->guard($request)) return $redirect;

        $products = $request->session()->get('products', []);
        $query = trim((string) $request->query('q', ''));
        if ($query !== '') {
            $products = array_filter($products, fn ($product) => str_contains(mb_strtolower($product['name']), mb_strtolower($query)));
        }

        return view('home', [
            'products' => $products,
            'role' => $request->session()->get('role', 'buyer'),
        ]);
    }

    public function switchRole(Request $request)
    {
        if ($redirect = $this->guard($request)) return $redirect;
        $newRole = $request->session()->get('role', 'buyer') === 'buyer' ? 'seller' : 'buyer';
        $request->session()->put('role', $newRole);
        return back()->with('success', 'Peran demo sekarang: ' . strtoupper($newRole) . '.');
    }

    public function notifications(Request $request)
    {
        if ($redirect = $this->guard($request)) return $redirect;

        $role = $request->session()->get('role', 'buyer');
        $all = $request->session()->get('notifications', []);
        $type = $role === 'seller' ? 'bid' : 'payment';
        $items = array_values(array_filter($all, fn ($item) => $item['type'] === $type));
        $items = array_reverse($items);
        $grouped = [];
        foreach ($items as $item) {
            $createdAt = isset($item['created_at']) ? Carbon::parse($item['created_at']) : now();
            $group = $createdAt->isToday() ? 'Hari ini' : 'Minggu ini';
            $grouped[$group][] = $item;
        }

        return view('notifikasi', ['grouped' => $grouped]);
    }

    public function readNotification(Request $request, int $id)
    {
        if ($redirect = $this->guard($request)) return $redirect;

        $items = $request->session()->get('notifications', []);
        foreach ($items as &$item) {
            if ((int) $item['id'] === $id) $item['read'] = true;
        }
        unset($item);
        $request->session()->put('notifications', $items);

        foreach ($items as $item) {
            if ((int) $item['id'] === $id) {
                // Notifikasi pembayaran lama (pesanan sudah dibatalkan/dibayar) diarahkan ke detail produk.
                return $item['type'] === 'payment' && $this->acceptedBid($request, $item['product_id'])
                    && !$this->getProduct($request, $item['product_id'])['sold']
                    ? redirect()->route('payment', $item['product_id'])
                    : redirect()->route('product.detail', $item['product_id']);
            }
        }
        return redirect()->route('notifications');
    }

    public function createProduct(Request $request)
    {
        if ($redirect = $this->guard($request)) return $redirect;
        abort_unless($request->session()->get('role') === 'seller', 403);
        return view('produk.tambah');
    }

    public function storeProduct(Request $request)
    {
        if ($redirect = $this->guard($request)) return $redirect;
        abort_unless($request->session()->get('role') === 'seller', 403);

        $data = $request->validate([
            'name' => 'required|string|max:100',
            'price' => 'required|integer|min:1',
            'min' => 'required|integer|min:1',
            'max' => 'required|integer|gte:min',
            'location' => 'required|string|max:100',
            'description' => 'required|string|max:1000',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ], [
            'required' => 'Semua data wajib diisi (foto boleh dikosongkan).',
            'max.gte' => 'Harga tawar tertinggi tidak boleh di bawah harga terendah.',
            'photo.image' => 'Foto harus berupa gambar.',
            'photo.mimes' => 'Format foto harus JPG, PNG, atau WebP.',
            'photo.max' => 'Ukuran foto maksimal 2 MB.',
            'photo.uploaded' => 'Foto gagal diunggah. Pastikan ukurannya maksimal 2 MB.',
        ]);

        $photo = null;
        if ($request->hasFile('photo')) {
            // Disimpan langsung di public/ sehingga tidak perlu "php artisan storage:link".
            $file = $request->file('photo');
            $filename = $file->hashName();
            $file->move(public_path('uploads/produk'), $filename);
            $photo = 'uploads/produk/' . $filename;
        }

        $products = $request->session()->get('products', []);
        $id = $products ? max(array_keys($products)) + 1 : 1;
        $products[$id] = [
            'id' => $id,
            'name' => $data['name'],
            'price' => (int) $data['price'],
            'location' => $data['location'],
            'description' => $data['description'],
            'seller' => $this->currentUser($request)['name'],
            'min' => (int) $data['min'],
            'max' => (int) $data['max'],
            'sold' => false,
            'photo' => $photo,
        ];
        $request->session()->put('products', $products);

        return redirect()->route('home')->with('success', 'Produk berhasil ditambahkan.');
    }

    public function cancelOrder(Request $request, int $id)
    {
        if ($redirect = $this->guard($request)) return $redirect;
        abort_unless($request->session()->get('role', 'buyer') === 'buyer', 403);
        $this->getProduct($request, $id);

        abort_if($request->session()->get('received_' . $id), 403, 'Pesanan yang sudah diterima tidak bisa dibatalkan.');

        $hasOrder = $request->session()->has('order_' . $id);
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
            $request->session()->forget('order_' . $id);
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
        if ($redirect = $this->guard($request)) return $redirect;

        $product = $this->getProduct($request, $id);
        $role = $request->session()->get('role', 'buyer');
        $order = $request->session()->get('order_' . $id);

        // Seller pemilik produk yang sudah dibayar langsung masuk ke jadwal pengiriman.
        if ($role === 'seller' && $order) {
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
        if ($redirect = $this->guard($request)) return $redirect;
        abort_unless($request->session()->get('role', 'buyer') === 'buyer', 403);
        $product = $this->getProduct($request, $id);
        abort_if($product['sold'], 403, 'Produk sudah terjual.');
        return view('produk.tawar', compact('product'));
    }

    public function storeBid(Request $request, int $id)
    {
        if ($redirect = $this->guard($request)) return $redirect;
        abort_unless($request->session()->get('role', 'buyer') === 'buyer', 403);

        $product = $this->getProduct($request, $id);
        abort_if($product['sold'], 403, 'Produk sudah terjual.');

        $amount = (int) preg_replace('/\\D+/', '', (string) $request->input('amount', ''));
        if ($amount < $product['min'] || $amount > $product['max']) {
            return back()->withErrors(['amount' => 'Harga penawaran harus berada dalam rentang seller.'])->withInput();
        }

        $bids = $request->session()->get('bids', []);
        $bidId = 1;
        foreach ($bids as $bid) $bidId = max($bidId, ((int) $bid['id']) + 1);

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
            'text' => 'mengajukan penawaran Rp ' . number_format($amount, 0, ',', '.') . ' untuk produk Anda.',
            'time' => 'Baru saja',
            'created_at' => now()->toDateTimeString(),
            'read' => false,
        ];
        $request->session()->put('notifications', $notifications);

        return redirect()->route('product.bid', $id)->with('bid_waiting', true);
    }

    public function decideBid(Request $request, int $id)
    {
        if ($redirect = $this->guard($request)) return $redirect;
        abort_unless($request->session()->get('role') === 'seller', 403);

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
                'name' => '[Dummy] Seller',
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
        if ($redirect = $this->guard($request)) return $redirect;
        abort_unless($request->session()->get('role', 'buyer') === 'buyer', 403);
        $product = $this->getProduct($request, $id);
        $accepted = $this->acceptedBid($request, $id);
        abort_unless($accepted, 403, 'Pembayaran hanya tersedia setelah seller menerima penawaran.');
        abort_if($product['sold'], 403, 'Produk sudah dibayar.');
        return view('pembayaran', compact('product', 'accepted'));
    }

    public function storePayment(Request $request, int $id)
    {
        if ($redirect = $this->guard($request)) return $redirect;
        abort_unless($request->session()->get('role', 'buyer') === 'buyer', 403);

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
        $request->session()->put('order_' . $id, $orders);

        $products = $request->session()->get('products', []);
        $products[$id]['sold'] = true;
        $request->session()->put('products', $products);

        return redirect()->route('shipping.tracking', $id)->with('success', 'Pembelian berhasil disimulasikan. Produk kini Sold Out.');
    }

    public function shippingSchedule(Request $request, int $id)
    {
        if ($redirect = $this->guard($request)) return $redirect;
        abort_unless($request->session()->get('role') === 'seller', 403);
        $order = $request->session()->get('order_' . $id);
        abort_unless($order, 404, 'Belum ada pesanan untuk produk ini.');
        $product = $this->getProduct($request, $id);
        return view('pengiriman.jadwal', compact('product', 'order'));
    }

    public function tracking(Request $request, int $id)
    {
        if ($redirect = $this->guard($request)) return $redirect;
        $order = $request->session()->get('order_' . $id);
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
        if ($redirect = $this->guard($request)) return $redirect;
        abort_unless($request->session()->get('role') === 'buyer', 403);
        abort_unless($request->session()->has('order_' . $id), 404);
        $request->session()->put('received_' . $id, true);
        return back()->with('success', 'Pesanan ditandai sudah diterima.');
    }

    public function profile(Request $request)
    {
        if ($redirect = $this->guard($request)) return $redirect;
        return view('profil');
    }

    public function updateProfile(Request $request)
    {
        if ($redirect = $this->guard($request)) return $redirect;

        $data = $request->validate([
            'name' => 'required|string|max:100',
            'phone' => ['required', 'regex:/^[0-9+()\\- ]{8,20}$/'],
            'email' => 'required|email|max:150',
            'address' => 'required|string|max:500',
            'new_password' => 'nullable|string|min:6',
            'photo' => 'nullable|image|max:2048',
        ]);

        $user = $this->currentUser($request);
        foreach (['name', 'phone', 'email', 'address'] as $field) $user[$field] = $data[$field];
        if (!empty($data['new_password'])) $user['password'] = Hash::make($data['new_password']);
        if ($request->hasFile('photo')) $user['photo'] = $request->file('photo')->store('profile', 'public');

        $request->session()->put('user', $user);
        $accounts = $request->session()->get('demo_accounts', []);
        foreach ($accounts as $key => $account) {
            if ((int) $account['id'] === (int) $user['id']) $accounts[$key] = $user;
        }
        $request->session()->put('demo_accounts', $accounts);

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    public function deleteAccount(Request $request)
    {
        if ($redirect = $this->guard($request)) return $redirect;
        $request->validate(['confirm_password' => 'required|string']);

        $user = $this->currentUser($request);
        if (!Hash::check($request->input('confirm_password'), $user['password'])) {
            return back()->withErrors(['confirm_password' => 'Password tidak cocok. Akun tidak dihapus.']);
        }

        $accounts = $request->session()->get('demo_accounts', []);
        foreach ($accounts as $key => $account) {
            if ((int) $account['id'] === (int) $user['id']) unset($accounts[$key]);
        }
        $request->session()->put('demo_accounts', $accounts);
        $request->session()->forget(['user', 'role']);
        $request->session()->regenerateToken();

        return redirect()->route('register')->with('success', 'Akun demo dihapus dari session.');
    }
}
