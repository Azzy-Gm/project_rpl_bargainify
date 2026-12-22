<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\MarketplaceController;

Route::get('/', fn () => redirect()->route('login'));

Route::get('/register', [MarketplaceController::class, 'register'])->name('register');
Route::post('/register', [MarketplaceController::class, 'storeRegister'])->name('register.store');
Route::get('/login', [MarketplaceController::class, 'login'])->name('login');
Route::post('/login', [MarketplaceController::class, 'storeLogin'])->name('login.store');
Route::post('/logout', [MarketplaceController::class, 'logout'])->name('logout');

Route::get('/home', [MarketplaceController::class, 'home'])->name('home');
Route::post('/peran', [MarketplaceController::class, 'switchRole'])->name('role.switch');

Route::get('/notifikasi', [MarketplaceController::class, 'notifications'])->name('notifications');
Route::post('/notifikasi/{id}/baca', [MarketplaceController::class, 'readNotification'])->name('notifications.read');

Route::get('/produk/tambah', [MarketplaceController::class, 'createProduct'])->name('product.create');
Route::post('/produk', [MarketplaceController::class, 'storeProduct'])->name('product.store');
Route::post('/produk/{id}/batalkan', [MarketplaceController::class, 'cancelOrder'])->name('order.cancel');

Route::get('/produk/{id}', [MarketplaceController::class, 'product'])->name('product.detail');
Route::get('/produk/{id}/tawar', [MarketplaceController::class, 'bid'])->name('product.bid');
Route::post('/produk/{id}/tawar', [MarketplaceController::class, 'storeBid'])->name('product.bid.store');
Route::post('/penawaran/{id}/keputusan', [MarketplaceController::class, 'decideBid'])->name('bid.decide');

Route::get('/pembayaran/{id}', [MarketplaceController::class, 'payment'])->name('payment');
Route::post('/pembayaran/{id}', [MarketplaceController::class, 'storePayment'])->name('payment.store');

Route::get('/pengiriman/{id}/jadwal', [MarketplaceController::class, 'shippingSchedule'])->name('shipping.schedule');
Route::get('/pengiriman/{id}/tracking', [MarketplaceController::class, 'tracking'])->name('shipping.tracking');
Route::post('/pengiriman/{id}/diterima', [MarketplaceController::class, 'received'])->name('shipping.received');

Route::get('/profil', [MarketplaceController::class, 'profile'])->name('profile');
Route::post('/profil', [MarketplaceController::class, 'updateProfile'])->name('profile.update');
Route::post('/profil/hapus-akun', [MarketplaceController::class, 'deleteAccount'])->name('profile.delete');
