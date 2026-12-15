<?php

namespace App\Support;

use App\Models\Product;
use Illuminate\Support\Collection;

/**
 * Keranjang belanja berbasis session: ["id_produk:satuan" => jumlah], mis. ["12:pcs" => 2, "12:pack" => 1].
 * Satuan = pcs atau pack. Stok dihitung dalam pcs (1 pack = pack_size pcs).
 * Tidak perlu login, dan tidak butuh tabel baru.
 */
class Cart
{
    private const KEY = 'cart';

    public static function key(int $productId, string $unit): string
    {
        return $productId.':'.$unit;
    }

    /** @return array<string,int> */
    public static function raw(): array
    {
        $cart = [];

        foreach (session(self::KEY, []) as $key => $quantity) {
            // format lama [id_produk => jumlah] dianggap satuan pcs
            $normalized = str_contains((string) $key, ':') ? (string) $key : $key.':pcs';
            $cart[$normalized] = ($cart[$normalized] ?? 0) + (int) $quantity;
        }

        return $cart;
    }

    /** Jumlah total barang (semua quantity dijumlahkan). */
    public static function count(): int
    {
        return (int) array_sum(self::raw());
    }

    /** Tambah barang; jumlah dibatasi stok. Mengembalikan jumlah akhir baris tsb di keranjang. */
    public static function add(Product $product, int $quantity = 1, string $unit = 'pcs'): int
    {
        if (! $product->supportsUnit($unit)) {
            return 0;
        }

        $cart = self::raw();
        $key = self::key($product->id, $unit);
        $new = min(($cart[$key] ?? 0) + $quantity, self::maxQuantity($product, $unit, $cart));

        if ($new < 1) {
            return 0;
        }

        $cart[$key] = $new;
        session([self::KEY => $cart]);

        return $new;
    }

    /** Ubah jumlah (kurang dari 1 = hapus); dibatasi stok. */
    public static function set(Product $product, int $quantity, string $unit = 'pcs'): void
    {
        if (! $product->supportsUnit($unit)) {
            return;
        }

        $cart = self::raw();
        $key = self::key($product->id, $unit);
        $quantity = min($quantity, self::maxQuantity($product, $unit, $cart));

        if ($quantity < 1) {
            unset($cart[$key]);
        } else {
            $cart[$key] = $quantity;
        }

        session([self::KEY => $cart]);
    }

    public static function remove(Product $product, string $unit = 'pcs'): void
    {
        $cart = self::raw();
        unset($cart[self::key($product->id, $unit)]);
        session([self::KEY => $cart]);
    }

    /** Kosongkan keranjang (dipakai setelah checkout berhasil). */
    public static function clear(): void
    {
        session()->forget(self::KEY);
    }

    /**
     * Jumlah maksimum satuan ini: stok (pcs) dikurangi pcs yang sudah dipakai baris satuan LAIN
     * milik produk yang sama, lalu dibagi isi per satuan.
     */
    private static function maxQuantity(Product $product, string $unit, array $cart): int
    {
        $other = $unit === 'pack' ? 'pcs' : 'pack';
        $usedByOther = ($cart[self::key($product->id, $other)] ?? 0) * $product->pcsPer($other);

        return intdiv(max(0, (int) $product->stock - $usedByOther), $product->pcsPer($unit));
    }

    /**
     * Isi keranjang beserta datanya dari database.
     *
     * @return Collection<int, array{key: string, product: Product, unit: string, quantity: int, unit_price: int, subtotal: int}>
     */
    public static function lines(): Collection
    {
        $cart = self::raw();

        if (empty($cart)) {
            return collect();
        }

        $ids = collect(array_keys($cart))->map(fn ($key) => (int) explode(':', (string) $key)[0])->unique()->all();
        $products = Product::whereIn('id', $ids)->get()->keyBy('id');

        $lines = [];
        $valid = [];

        foreach ($cart as $key => $quantity) {
            [$id, $unit] = explode(':', (string) $key);
            $product = $products->get((int) $id);

            // buang produk yang sudah tidak ada/nonaktif, atau satuan pack yang sudah dihapus admin
            if (! $product || ! $product->supportsUnit($unit)) {
                continue;
            }

            $valid[$key] = $quantity;
            $price = $product->unitPrice($unit);

            $lines[] = [
                'key'        => (string) $key,
                'product'    => $product,
                'unit'       => $unit,
                'quantity'   => $quantity,
                'unit_price' => $price,
                'subtotal'   => $price * $quantity,
            ];
        }

        if (count($valid) !== count($cart)) {
            session([self::KEY => $valid]);
        }

        return collect($lines);
    }

    public static function total(): int
    {
        return (int) self::lines()->sum('subtotal');
    }
}
