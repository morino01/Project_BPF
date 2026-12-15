<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

/**
 * Mengisi lokasi rak CONTOH berdasarkan kategori (hanya produk yang lokasinya masih kosong):
 * tiap kategori dapat satu huruf rak (A, B, C, ...), tiap 3 produk berbagi satu rak (A1, A2, ...).
 *
 * Aman dijalankan kapan saja, tidak menghapus data:  php artisan db:seed --class=ProductLocationSeeder
 * Sesuaikan dengan susunan toko sebenarnya lewat Admin > Kelola Produk > Edit.
 */
class ProductLocationSeeder extends Seeder
{
    public function run(): void
    {
        $letters = range('A', 'Z');

        foreach (Category::orderBy('id')->get() as $index => $category) {
            $letter = $letters[$index % count($letters)];

            $products = $category->products()->orderBy('products.id')->get();

            foreach ($products as $i => $product) {
                if ($product->shelf_location) {
                    continue; // jangan timpa yang sudah diisi manual
                }

                $product->shelf_location = 'Rak '.$letter.(intdiv($i, 3) + 1);

                if (! $product->storage_location) {
                    $product->storage_location = 'Gudang belakang, area '.$letter;
                }

                $product->save();
            }
        }
    }
}
