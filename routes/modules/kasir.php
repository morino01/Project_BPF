<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| BAGIAN 3 (Teman 2): Kasir (POS), Pesanan Masuk, Shift & Pengeluaran
|--------------------------------------------------------------------------
*/

/* Kasir: transaksi, riwayat, struk */
Route::middleware(['auth', \App\Http\Middleware\EnsureKasir::class])
    ->prefix('kasir')
    ->name('kasir.')
    ->group(function () {
        Route::get('/', [\App\Http\Controllers\KasirController::class, 'index'])->name('index');
        Route::post('/', [\App\Http\Controllers\KasirController::class, 'store'])->name('store');
        Route::get('/riwayat', [\App\Http\Controllers\KasirController::class, 'history'])->name('history');
        Route::get('/struk/{sale}', [\App\Http\Controllers\KasirController::class, 'show'])->name('receipt');
    });

/* Kasir: pesanan masuk */
Route::middleware(['auth', \App\Http\Middleware\EnsureKasir::class])
    ->prefix('kasir')
    ->name('kasir.')
    ->group(function () {
        Route::get('/pesanan', [\App\Http\Controllers\KasirOrderController::class, 'index'])->name('orders');
        Route::get('/pesanan/jumlah', [\App\Http\Controllers\KasirOrderController::class, 'count'])->name('orders.count');
        Route::post('/pesanan/{id}/batal', [\App\Http\Controllers\KasirOrderController::class, 'cancel'])->whereNumber('id')->name('orders.cancel');
    });

/* Pengeluaran kas: boleh dicatat admin & kasir */
Route::middleware(['auth', \App\Http\Middleware\EnsureStaff::class])
    ->prefix('pengeluaran')
    ->name('expense.')
    ->group(function () {
        Route::get('/', [\App\Http\Controllers\ExpenseController::class, 'index'])->name('index');
        Route::post('/', [\App\Http\Controllers\ExpenseController::class, 'store'])->name('store');
    });

/* Shift kasir: buka & tutup (kasir) */
Route::middleware(['auth', \App\Http\Middleware\EnsureKasir::class])
    ->prefix('kasir')
    ->name('kasir.')
    ->group(function () {
        Route::get('/shift', [\App\Http\Controllers\ShiftController::class, 'show'])->name('shift');
        Route::post('/shift/buka', [\App\Http\Controllers\ShiftController::class, 'open'])->name('shift.open');
        Route::post('/shift/tutup', [\App\Http\Controllers\ShiftController::class, 'close'])->name('shift.close');
    });

/* Admin: batalkan pengeluaran & riwayat shift */
Route::middleware(['auth', \App\Http\Middleware\EnsureAdmin::class])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::post('/pengeluaran/{id}/batal', [\App\Http\Controllers\ExpenseController::class, 'void'])->whereNumber('id')->name('expense.void');
        Route::get('/shift', [\App\Http\Controllers\ShiftController::class, 'history'])->name('shifts');
    });
