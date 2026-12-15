<?php

use App\Http\Controllers\CartController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ShopController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/shop', [ShopController::class, 'index'])->name('shop.index');
Route::get('/shop/{product}', [ShopController::class, 'show'])->name('shop.show');

Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart/add/{product}', [CartController::class, 'store'])->name('cart.add');
Route::post('/cart/update', [CartController::class, 'update'])->name('cart.update');
Route::post('/cart/remove/{product}', [CartController::class, 'destroy'])->name('cart.remove');


/*
|--------------------------------------------------------------------------
| Login & Kasir (khusus staf — halaman pelanggan di atas tetap tanpa login)
|--------------------------------------------------------------------------
*/
Route::get('/login', [\App\Http\Controllers\AuthController::class, 'create'])->name('login');
Route::post('/login', [\App\Http\Controllers\AuthController::class, 'store'])->name('login.store');
Route::post('/logout', [\App\Http\Controllers\AuthController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware(['auth', \App\Http\Middleware\EnsureKasir::class])
    ->prefix('kasir')
    ->name('kasir.')
    ->group(function () {
        Route::get('/', [\App\Http\Controllers\KasirController::class, 'index'])->name('index');
        Route::post('/', [\App\Http\Controllers\KasirController::class, 'store'])->name('store');
        Route::get('/riwayat', [\App\Http\Controllers\KasirController::class, 'history'])->name('history');
        Route::get('/struk/{sale}', [\App\Http\Controllers\KasirController::class, 'show'])->name('receipt');
    });


/*
|--------------------------------------------------------------------------
| Admin (khusus role "admin": dashboard & data penjualan)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', \App\Http\Middleware\EnsureAdmin::class])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', [\App\Http\Controllers\AdminController::class, 'dashboard'])->name('dashboard');
        Route::get('/penjualan', [\App\Http\Controllers\AdminController::class, 'sales'])->name('sales');
        Route::get('/penjualan/{sale}', [\App\Http\Controllers\AdminController::class, 'show'])->name('sales.show');
        Route::post('/penjualan/{sale}/batal', [\App\Http\Controllers\AdminController::class, 'void'])->name('sales.void');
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
        Route::delete('/produk/{id}', [\App\Http\Controllers\AdminProductController::class, 'destroy'])->whereNumber('id')->name('products.destroy');
    });

/* Stok: boleh dibuka admin dan kasir */
Route::middleware(['auth', \App\Http\Middleware\EnsureStaff::class])
    ->prefix('stok')
    ->name('stock.')
    ->group(function () {
        Route::get('/', [\App\Http\Controllers\StockController::class, 'index'])->name('index');
        Route::get('/riwayat', [\App\Http\Controllers\StockController::class, 'history'])->name('history');
        Route::post('/{id}', [\App\Http\Controllers\StockController::class, 'adjust'])->whereNumber('id')->name('adjust');
    });


/* Checkout pelanggan (tanpa login): hasilnya PESANAN yang muncul di dashboard kasir */
Route::get('/checkout', [\App\Http\Controllers\CheckoutController::class, 'create'])->name('checkout.create');
Route::post('/checkout', [\App\Http\Controllers\CheckoutController::class, 'store'])->middleware('throttle:5,1')->name('checkout.store');
Route::get('/pesanan/{token}', [\App\Http\Controllers\CheckoutController::class, 'show'])->where('token', '[A-Za-z0-9]{32}')->name('checkout.show');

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

/* Admin: keuangan (batalkan pengeluaran, tagihan supplier, arus kas, riwayat shift) */
Route::middleware(['auth', \App\Http\Middleware\EnsureAdmin::class])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::post('/pengeluaran/{id}/batal', [\App\Http\Controllers\ExpenseController::class, 'void'])->whereNumber('id')->name('expense.void');

        Route::get('/tagihan', [\App\Http\Controllers\SupplierBillController::class, 'index'])->name('bills');
        Route::post('/tagihan', [\App\Http\Controllers\SupplierBillController::class, 'store'])->name('bills.store');
        Route::post('/tagihan/{id}/bayar', [\App\Http\Controllers\SupplierBillController::class, 'pay'])->whereNumber('id')->name('bills.pay');
        Route::delete('/tagihan/{id}', [\App\Http\Controllers\SupplierBillController::class, 'destroy'])->whereNumber('id')->name('bills.destroy');

        Route::get('/arus-kas', [\App\Http\Controllers\CashflowController::class, 'index'])->name('cashflow');
        Route::get('/shift', [\App\Http\Controllers\ShiftController::class, 'history'])->name('shifts');
    });
