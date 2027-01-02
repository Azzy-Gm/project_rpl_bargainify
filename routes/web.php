<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BidController;
use App\Http\Controllers\MarketplaceController;
use App\Http\Controllers\ProdukController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ShipmentController;
use App\Http\Controllers\TransactionController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));

Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->name('register.store');
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.store');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::get('/home', [MarketplaceController::class, 'home'])->name('home');

Route::get('/notifikasi', [MarketplaceController::class, 'notifications'])->name('notifications');
Route::post('/notifikasi/{id}/baca', [MarketplaceController::class, 'readNotification'])->name('notifications.read');

Route::get('/products/{id}', [ProdukController::class, 'show'])->name('products.show');

Route::get('/produk/tambah', [MarketplaceController::class, 'createProduct'])->name('product.create');
Route::post('/produk', [MarketplaceController::class, 'storeProduct'])->name('product.store');
Route::get('/produk-saya/{product}', [MarketplaceController::class, 'showMyProduct'])->middleware('auth')->name('product.my.show');
Route::get('/produk-saya/{product}/edit', [MarketplaceController::class, 'editProduct'])->middleware('auth')->name('product.edit');
Route::put('/produk-saya/{product}', [MarketplaceController::class, 'updateProduct'])->middleware('auth')->name('product.update');
Route::delete('/produk-saya/{product}/images/{image}', [MarketplaceController::class, 'destroyProductImage'])->middleware('auth')->name('product.images.destroy');
Route::delete('/produk-saya/{product}', [MarketplaceController::class, 'destroyProduct'])->middleware('auth')->name('product.destroy');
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

Route::middleware('auth')->group(function () {
    Route::get('/produk-saya/{product}/bids', [BidController::class, 'index'])->name('product.bids');
    Route::post('/products/{product}/bids', [BidController::class, 'store'])->name('bids.store');
    Route::put('/bids/{bid}', [BidController::class, 'update'])->name('bids.update');
    Route::patch('/bids/{bid}/cancel', [BidController::class, 'cancel'])->name('bids.cancel');
    Route::patch('/bids/{bid}/accept', [BidController::class, 'accept'])->name('bids.accept');
    Route::patch('/bids/{bid}/reject', [BidController::class, 'reject'])->name('bids.reject');

    Route::get('/transactions/{transaction}/payment', [TransactionController::class, 'payment'])->name('transactions.payment');
    Route::post('/transactions/{transaction}/pay', [TransactionController::class, 'pay'])->name('transactions.pay');
    Route::patch('/transactions/{transaction}/cancel', [TransactionController::class, 'cancel'])->name('transactions.cancel');

    Route::get('/transactions/{transaction}/shipment', [ShipmentController::class, 'show'])->name('transactions.shipment');
    Route::post('/transactions/{transaction}/shipment/schedule', [ShipmentController::class, 'schedule'])->name('shipments.schedule');
    Route::patch('/transactions/{transaction}/shipment/approve', [ShipmentController::class, 'approve'])->name('shipments.approve');
    Route::patch('/transactions/{transaction}/shipment/reject', [ShipmentController::class, 'reject'])->name('shipments.reject');
    Route::patch('/transactions/{transaction}/shipment/status', [ShipmentController::class, 'updateStatus'])->name('shipments.update-status');
    Route::post('/transactions/{transaction}/shipment/complete', [ShipmentController::class, 'complete'])->name('shipments.complete');

    Route::get('/transactions/{transaction}/report', [ReportController::class, 'create'])->name('reports.create');
    Route::post('/transactions/{transaction}/report', [ReportController::class, 'store'])->name('reports.store');
});

Route::prefix('admin')->name('admin.')->middleware('auth')->group(function () {
    Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');

    Route::get('/products/{product}', [AdminController::class, 'showProduct'])->name('products.show');
    Route::patch('/products/{product}/approve', [AdminController::class, 'approveProduct'])->name('products.approve');
    Route::patch('/products/{product}/reject', [AdminController::class, 'rejectProduct'])->name('products.reject');

    Route::get('/reports/{report}', [AdminController::class, 'showReport'])->name('reports.show');
    Route::patch('/reports/{report}/resolve', [AdminController::class, 'resolveReport'])->name('reports.resolve');

    Route::get('/transactions/{transaction}', [AdminController::class, 'showTransaction'])->name('transactions.show');
    Route::patch('/transactions/{transaction}/complete', [AdminController::class, 'completeTransaction'])->name('transactions.complete');

    Route::get('/users/{user}', [AdminController::class, 'showUser'])->name('users.show');
    Route::delete('/users/{user}', [AdminController::class, 'destroyUser'])->name('users.destroy');

    Route::get('/profile', [AdminController::class, 'editProfile'])->name('profile.edit');
    Route::put('/profile', [AdminController::class, 'updateProfile'])->name('profile.update');

    Route::get('/notifications', [AdminController::class, 'notifications'])->name('notifications.index');
    Route::patch('/notifications/read-all', [AdminController::class, 'readAllNotifications'])->name('notifications.read-all');
    Route::patch('/notifications/{id}/read', [AdminController::class, 'readNotification'])->name('notifications.read');
});
