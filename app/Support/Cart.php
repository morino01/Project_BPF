<?php

namespace App\Support;

use App\Models\Product;
use Illuminate\Support\Collection;

/**
 * Keranjang belanja berbasis session: [product_id => quantity].
 * Tidak perlu login, dan tidak butuh tabel baru.
 */
class Cart
{
    private const KEY = 'cart';

    /** @return array<int,int> */
    public static function raw(): array
    {
        return session(self::KEY, []);
    }

    /** Jumlah total barang (semua quantity dijumlahkan). */
    public static function count(): int
    {
        return (int) array_sum(self::raw());
    }

    /** Tambah barang; jumlah dibatasi stok. Mengembalikan jumlah akhir di keranjang. */
    public static function add(Product $product, int $quantity = 1): int
    {
        $cart = self::raw();
        $new = min(($cart[$product->id] ?? 0) + $quantity, $product->stock);

        if ($new < 1) {
            return 0;
        }

        $cart[$product->id] = $new;
        session([self::KEY => $cart]);

        return $new;
    }

    /** Ubah jumlah (kurang dari 1 = hapus); dibatasi stok. */
    public static function set(Product $product, int $quantity): void
    {
        $cart = self::raw();
        $quantity = min($quantity, $product->stock);

        if ($quantity < 1) {
            unset($cart[$product->id]);
        } else {
            $cart[$product->id] = $quantity;
        }

        session([self::KEY => $cart]);
    }

    public static function remove(Product $product): void
    {
        $cart = self::raw();
        unset($cart[$product->id]);
        session([self::KEY => $cart]);
    }

    /**
     * Isi keranjang beserta datanya dari database.
     *
     * @return Collection<int, array{product: Product, quantity: int, subtotal: int}>
     */
    public static function lines(): Collection
    {
        $cart = self::raw();

        if (empty($cart)) {
            return collect();
        }

        $products = Product::whereIn('id', array_keys($cart))->get()->keyBy('id');

        // buang produk yang sudah dihapus dari database
        $valid = array_intersect_key($cart, $products->all());
        if (count($valid) !== count($cart)) {
            session([self::KEY => $valid]);
        }

        return collect($valid)->map(fn ($quantity, $id) => [
            'product'  => $products[$id],
            'quantity' => $quantity,
            'subtotal' => $products[$id]->final_price * $quantity,
        ])->values();
    }

    public static function total(): int
    {
        return (int) self::lines()->sum('subtotal');
    }
}
