<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        // [nama, gambar (opsional, untuk carousel home)]
        $categoryData = [
            ['Buah Segar',        'img/categories/cat-1.jpg'],
            ['Buah Kering',       'img/categories/cat-2.jpg'],
            ['Sayuran',           'img/categories/cat-3.jpg'],
            ['Minuman Buah',      'img/categories/cat-4.jpg'],
            ['Daging Segar',      'img/categories/cat-5.jpg'],
            ['Jeruk',             null],
            ['Makanan Cepat Saji', null],
            ['Hasil Laut',        null],
            ['Mentega & Telur',   null],
            ['Oatmeal',           null],
        ];

        $categories = [];
        foreach ($categoryData as [$name, $image]) {
            $categories[$name] = Category::create([
                'name'  => $name,
                'slug'  => Str::slug($name),
                'image' => $image,
            ]);
        }

        $lorem = 'Produk segar berkualitas, dipilih langsung dari petani dan pemasok lokal. '
            .'Disimpan dalam suhu yang tepat agar kesegarannya terjaga sampai di tangan Anda. '
            .'Ganti deskripsi ini dengan data asli Anda.';

        // name, price (Rp), discount %, stock, weight kg, image, featured, rating, reviews, categories
        $products = [
            ['Jeruk Pontianak 1 kg',          32000,  0, 50, 1.00, 'img/product/product-1.jpg',  true,  4.5, 18, ['Jeruk', 'Buah Segar']],
            ['Brokoli Organik 500 g',         18000,  0, 40, 0.50, 'img/product/product-2.jpg',  true,  4.0, 12, ['Sayuran']],
            ['Daging Sapi Has Dalam 500 g',   98000, 10, 20, 0.50, 'img/product/product-3.jpg',  true,  4.8, 31, ['Daging Segar']],
            ['Chicken Nugget Premium 500 g',  45000,  0, 35, 0.50, 'img/product/product-4.jpg',  true,  3.9,  7, ['Makanan Cepat Saji', 'Daging Segar']],
            ['Apel Fuji 1 kg',                55000, 15, 30, 1.00, 'img/product/product-5.jpg',  true,  4.6, 25, ['Buah Segar']],
            ['Wortel Brastagi 1 kg',          20000,  0, 60, 1.00, 'img/product/product-6.jpg',  true,  4.2,  9, ['Sayuran']],
            ['Fillet Ayam Segar 500 g',       42000,  0, 25, 0.50, 'img/product/product-7.jpg',  true,  4.4, 14, ['Daging Segar']],
            ['French Fries Beku 1 kg',        38000,  0, 45, 1.00, 'img/product/product-8.jpg',  true,  4.1, 11, ['Makanan Cepat Saji']],
            ['Kismis & Kacang Campur 250 g',  36000, 20, 70, 0.25, 'img/product/product-9.jpg',  false, 4.3, 16, ['Buah Kering']],
            ['Kurma Ajwa 500 g',              85000, 10, 18, 0.50, 'img/product/product-10.jpg', false, 4.9, 40, ['Buah Kering']],
            ['Jus Jeruk Peras 1 L',           28000,  0, 55, 1.00, 'img/product/product-11.jpg', false, 4.0,  6, ['Minuman Buah', 'Jeruk']],
            ['Jus Apel 1 L',                  26000,  0, 55, 1.00, 'img/product/product-12.jpg', false, 3.8,  4, ['Minuman Buah']],
            ['Udang Segar 500 g',             75000,  5, 15, 0.50, 'img/featured/feature-1.jpg', false, 4.7, 22, ['Hasil Laut']],
            ['Telur Ayam Kampung 10 butir',   34000,  0, 80, 0.60, 'img/featured/feature-2.jpg', false, 4.5, 19, ['Mentega & Telur']],
            ['Oatmeal Instan 800 g',          48000, 20, 40, 0.80, 'img/featured/feature-3.jpg', false, 4.2, 10, ['Oatmeal']],
            ['Bayam Hijau 250 g',              8000,  0, 90, 0.25, 'img/featured/feature-4.jpg', false, 3.7,  3, ['Sayuran']],
        ];

        foreach ($products as $i => [$name, $price, $discount, $stock, $weight, $image, $featured, $rating, $reviews, $cats]) {
            $product = new Product([
                'name'             => $name,
                'slug'             => Str::slug($name),
                'description'      => $lorem,
                'price'            => $price,
                'discount_percent' => $discount,
                'stock'            => $stock,
                'weight'           => $weight,
                'image'            => $image,
                'is_featured'      => $featured,
                'rating'           => $rating,
                'reviews_count'    => $reviews,
            ]);
            $product->created_at = now()->subDays($i); // supaya "Latest Products" punya urutan
            $product->save();

            $product->categories()->attach(
                collect($cats)->map(fn ($c) => $categories[$c]->id)->all()
            );
        }
    }
}
