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
| Route per modul tim
|--------------------------------------------------------------------------
| Setiap file di routes/modules/ otomatis dimuat (urut abjad). Tiap anggota hanya mengubah
| file miliknya, jadi tidak ada bentrok saat merge:
|   admin.php  -> Bagian 1 (Ketua)
|   kasir.php  -> Bagian 3 (Teman 2)
|   store.php  -> Bagian 2 (Teman 1)
*/
foreach (glob(__DIR__.'/modules/*.php') as $moduleRoutes) {
    require $moduleRoutes;
}
