<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| BAGIAN 2 (Teman 1): Toko Pelanggan (checkout), Stok & Tagihan Supplier
|--------------------------------------------------------------------------
*/

/* Checkout pelanggan (tanpa login): hasilnya PESANAN yang muncul di dashboard kasir */
Route::get('/checkout', [\App\Http\Controllers\CheckoutController::class, 'create'])->name('checkout.create');
Route::post('/checkout', [\App\Http\Controllers\CheckoutController::class, 'store'])->middleware('throttle:5,1')->name('checkout.store');
Route::get('/pesanan/{token}', [\App\Http\Controllers\CheckoutController::class, 'show'])->where('token', '[A-Za-z0-9]{32}')->name('checkout.show');

/* Stok: boleh dibuka admin dan kasir */
Route::middleware(['auth', \App\Http\Middleware\EnsureStaff::class])
    ->prefix('stok')
    ->name('stock.')
    ->group(function () {
        Route::get('/', [\App\Http\Controllers\StockController::class, 'index'])->name('index');
        Route::get('/riwayat', [\App\Http\Controllers\StockController::class, 'history'])->name('history');
        Route::post('/{id}', [\App\Http\Controllers\StockController::class, 'adjust'])->whereNumber('id')->name('adjust');
    });

/* Admin: tagihan supplier */
Route::middleware(['auth', \App\Http\Middleware\EnsureAdmin::class])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/tagihan', [\App\Http\Controllers\SupplierBillController::class, 'index'])->name('bills');
        Route::post('/tagihan', [\App\Http\Controllers\SupplierBillController::class, 'store'])->name('bills.store');
        Route::post('/tagihan/{id}/bayar', [\App\Http\Controllers\SupplierBillController::class, 'pay'])->whereNumber('id')->name('bills.pay');
        Route::delete('/tagihan/{id}', [\App\Http\Controllers\SupplierBillController::class, 'destroy'])->whereNumber('id')->name('bills.destroy');
    });
