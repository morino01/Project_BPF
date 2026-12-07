<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| BAGIAN 1 (Ketua): Login, Panel Admin, Kelola Produk & Akun Kasir, Arus Kas
|--------------------------------------------------------------------------
*/

/* Login & logout (khusus staf — halaman pelanggan tetap tanpa login) */
Route::get('/login', [\App\Http\Controllers\AuthController::class, 'create'])->name('login');
Route::post('/login', [\App\Http\Controllers\AuthController::class, 'store'])->name('login.store');
Route::post('/logout', [\App\Http\Controllers\AuthController::class, 'destroy'])->middleware('auth')->name('logout');

/* Admin (khusus role "admin": dashboard & data penjualan) */
Route::middleware(['auth', \App\Http\Middleware\EnsureAdmin::class])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', [\App\Http\Controllers\AdminController::class, 'dashboard'])->name('dashboard');
        Route::get('/penjualan', [\App\Http\Controllers\AdminController::class, 'sales'])->name('sales');
        Route::get('/penjualan/{sale}', [\App\Http\Controllers\AdminController::class, 'show'])->name('sales.show');
    });

/* Admin: kelola akun kasir */
Route::middleware(['auth', \App\Http\Middleware\EnsureAdmin::class])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/kasir', [\App\Http\Controllers\AdminKasirController::class, 'index'])->name('cashiers');
        Route::post('/kasir', [\App\Http\Controllers\AdminKasirController::class, 'store'])->name('cashiers.store');
    });

/* Admin: kelola produk */
Route::middleware(['auth', \App\Http\Middleware\EnsureAdmin::class])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/produk', [\App\Http\Controllers\AdminProductController::class, 'index'])->name('products');
        Route::get('/produk/tambah', [\App\Http\Controllers\AdminProductController::class, 'create'])->name('products.create');
        Route::post('/produk', [\App\Http\Controllers\AdminProductController::class, 'store'])->name('products.store');
        Route::get('/produk/{id}/edit', [\App\Http\Controllers\AdminProductController::class, 'edit'])->whereNumber('id')->name('products.edit');
        Route::put('/produk/{id}', [\App\Http\Controllers\AdminProductController::class, 'update'])->whereNumber('id')->name('products.update');
        Route::post('/produk/{id}/status', [\App\Http\Controllers\AdminProductController::class, 'toggle'])->whereNumber('id')->name('products.toggle');
    });

/* Admin: laporan arus kas */
Route::middleware(['auth', \App\Http\Middleware\EnsureAdmin::class])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/arus-kas', [\App\Http\Controllers\CashflowController::class, 'index'])->name('cashflow');
    });
