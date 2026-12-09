<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProdukController;
use App\Http\Controllers\ProfilController;
use Illuminate\Support\Facades\Route;

// Belum login: hanya bisa ke login & register
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

// Sudah login. Pengunjung yang belum login otomatis dialihkan ke /login
Route::middleware('auth')->group(function () {
    Route::get('/', [ProdukController::class, 'index'])->name('home');
    Route::get('/produk/{id}', [ProdukController::class, 'show'])->whereNumber('id')->name('produk.show');
    Route::put('/profil', [ProfilController::class, 'update'])->name('profil.update');
    Route::delete('/profil', [ProfilController::class, 'destroy'])->name('profil.destroy');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});
