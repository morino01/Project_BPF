<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Data awal toko alat tulis kantor (ATK).
 *
 * CATATAN: harga & stok di bawah ini adalah ANGKA CONTOH. Sesuaikan lewat
 * Admin > Kelola Produk (atau ubah langsung di file ini lalu jalankan
 * `php artisan migrate:fresh --seed`).
 */
class ProductSeeder extends Seeder
{
    public function run(): void
    {
        // [nama, gambar (dipakai carousel di home)]
        $categoryData = [
            ['Alat Tulis',            'img/categories/cat-1.png'],
            ['Buku',                  'img/categories/cat-2.png'],
            ['Penggaris & Peruncing', 'img/categories/cat-3.png'],
            ['Lakban & Perekat',      'img/categories/cat-4.png'],
            ['Seni & Mewarnai',       'img/categories/cat-5.png'],
            ['Kertas & Karton',       'img/categories/cat-6.png'],
            ['Organizer & Arsip',     'img/categories/cat-7.png'],
        ];

        $categories = [];
        foreach ($categoryData as [$name, $image]) {
            $categories[$name] = Category::create([
                'name'  => $name,
                'slug'  => Str::slug($name),
                'image' => $image,
            ]);
        }

        // Harga = per PCS (Rupiah). Pack (opsional) = pack_size pcs seharga pack_price. Stok dalam pcs.
        // Kolom: nama, deskripsi, harga/pcs, stok, isi pack, harga pack, unggulan, kategori
        $products = [
            ['Ballpen',          'Pulpen ballpoint untuk menulis sehari-hari di sekolah maupun kantor. Tinta lancar dan tidak mudah meleber.',          3000,  240, 12, 33000, true,  'Alat Tulis'],
            ['Gelpen',           'Pulpen gel dengan tulisan halus dan pekat, nyaman dipakai menulis lama.',                                              4000,  240, 12, 45000, true,  'Alat Tulis'],
            ['Pensil',           'Pensil kayu untuk menulis dan menggambar. Mudah diraut dan hasil tulisan jelas.',                                      2500,  240, 12, 28000, true,  'Alat Tulis'],
            ['Penghapus Pensil', 'Penghapus karet lembut yang menghapus tulisan pensil sampai bersih tanpa merobek kertas.',                             2000,  150, 10, 18000, false, 'Alat Tulis'],
            ['Correction Pen',   'Pulpen koreksi cair untuk menutup salah tulis dengan cepat dan rapi.',                                                 8000,   60, 12, 90000, false, 'Alat Tulis'],
            ['Correction Tape',  'Pita koreksi kering, langsung bisa ditulis ulang tanpa menunggu.',                                                     7000,   72, 12, 80000, false, 'Alat Tulis'],

            ['Buku Tulis',       'Buku tulis bergaris untuk catatan sekolah dan kantor.',                                                                4000,  200, 10, 38000, true,  'Buku'],
            ['Buku Gambar',      'Buku gambar berkertas tebal untuk menggambar dan mewarnai.',                                                           8000,   80, 10, 75000, false, 'Buku'],
            ['Notebook',         'Notebook bersampul rapi untuk mencatat rapat, ide, atau jurnal pribadi.',                                             15000,   60, null, null, false, 'Buku'],
            ['Buku Agenda',      'Buku agenda untuk mencatat jadwal, janji, dan daftar tugas harian.',                                                  25000,   40, null, null, false, 'Buku'],

            ['Penggaris Plastik','Penggaris plastik ringan dengan skala cm dan inci yang jelas.',                                                        3000,  100, 12, 33000, false, 'Penggaris & Peruncing'],
            ['Penggaris Besi',   'Penggaris besi yang kuat, lurus, dan tidak mudah bengkok. Cocok untuk menggaris dan memotong.',                        8000,   60, null, null, false, 'Penggaris & Peruncing'],
            ['Peruncing',        'Peruncing pensil dengan mata pisau tajam, menghasilkan ujung pensil yang runcing dan rata.',                           3500,  100, 12, 40000, false, 'Penggaris & Peruncing'],

            ['Lakban Plastik',   'Lakban plastik bening untuk mengemas paket dan merekatkan kardus.',                                                    9000,   60,  6, 50000, true,  'Lakban & Perekat'],
            ['Lakban Kertas',    'Lakban kertas yang mudah dirobek dengan tangan dan bisa ditulisi. Mudah dilepas tanpa meninggalkan bekas.',            8000,   60,  6, 45000, false, 'Lakban & Perekat'],
            ['Cloth Tape',       'Lakban kain yang kuat dan fleksibel untuk menjilid buku, memperbaiki, dan merekatkan benda berat.',                   15000,   50, null, null, false, 'Lakban & Perekat'],
            ['Double Tape',      'Perekat dua sisi untuk menempel kertas, foto, dan kerajinan.',                                                         5000,  100, 12, 55000, false, 'Lakban & Perekat'],
            ['Double Foam',      'Perekat dua sisi berbahan busa yang tebal dan kuat, cocok untuk menempel permukaan kurang rata.',                      7000,   80, 12, 78000, false, 'Lakban & Perekat'],

            ['Pensil Warna',     'Satu set pensil warna dengan warna cerah dan mudah dipadukan, untuk menggambar dan mewarnai.',                       25000,   60, null, null, true,  'Seni & Mewarnai'],
            ['Acrylic Colours',  'Cat akrilik berwarna pekat, cepat kering, dan bisa dipakai di kanvas, kertas, maupun kayu.',                         20000,   40, null, null, false, 'Seni & Mewarnai'],
            ['Brush Pen',        'Pulpen berujung kuas untuk kaligrafi, lettering, dan ilustrasi.',                                                     18000,   50, null, null, false, 'Seni & Mewarnai'],
            ['Oil Pastel',       'Krayon minyak yang lembut dan pekat, mudah diblender untuk hasil warna yang halus.',                                  22000,   50, null, null, false, 'Seni & Mewarnai'],
            ['Crayon',           'Crayon warna-warni untuk mewarnai dan menggambar, aman dan nyaman digenggam anak.',                                   15000,   60, null, null, false, 'Seni & Mewarnai'],
            ['Water Colours',    'Cat air berwarna cerah untuk melukis dan mewarnai, mudah dicampur dan dilarutkan.',                                   25000,   40, null, null, false, 'Seni & Mewarnai'],

            ['Kertas HVS',       'Kertas HVS untuk print, fotokopi, dan menulis. Dijual per lembar atau per rim (500 lembar).',                           150, 5000, 500, 52000, true,  'Kertas & Karton'],
            ['Kertas Double Folio','Kertas bergaris ukuran double folio untuk ujian dan tugas tulis.',                                                    300, 1000, 100, 25000, false, 'Kertas & Karton'],
            ['Karton Manila',    'Karton manila berwarna untuk prakarya, poster, kliping, dan sampul.',                                                  2500,  500,  50, 110000, false, 'Kertas & Karton'],
            ['Karton Buffalo',   'Karton buffalo bertekstur untuk prakarya, kartu, dan sampul laporan.',                                                 3500,  500,  50, 150000, false, 'Kertas & Karton'],
            ['Karton Asturo',    'Karton asturo yang kaku dan rata, cocok untuk papan alas dan prakarya.',                                               4000,  300,  50, 180000, false, 'Kertas & Karton'],
            ['Karton Dupleks',   'Karton dupleks untuk kemasan, kotak, dan cover buku.',                                                                 4500,  300,  50, 200000, false, 'Kertas & Karton'],

            ['Pencil Case',      'Tempat pensil dengan ruang luas untuk menyimpan pulpen, pensil, dan perlengkapan tulis.',                             20000,   40, null, null, true,  'Organizer & Arsip'],
            ['Clear Holder',     'Map plastik bening berkantong untuk menyimpan dan melindungi dokumen.',                                                3500,  150, 10, 30000, false, 'Organizer & Arsip'],
            ['Document Keeper',  'Map dokumen dengan penutup untuk membawa dan menyimpan berkas agar tetap rapi.',                                       12000,   60,  6, 66000, false, 'Organizer & Arsip'],
            ['Paper Clip',       'Klip kertas dari logam untuk menjepit lembaran dokumen. Dijual per kotak.',                                            5000,  120, 10, 45000, false, 'Organizer & Arsip'],
        ];

        foreach ($products as $i => [$name, $description, $price, $stock, $packSize, $packPrice, $featured, $category]) {
            $product = new Product([
                'name'             => $name,
                'slug'             => Str::slug($name),
                'description'      => $description,
                'price'            => $price,
                'discount_percent' => 0,
                'stock'            => $stock,
                'weight'           => null,
                'image'            => 'img/product/atk/'.Str::slug($name).'.png',
                'is_featured'      => $featured,
                'rating'           => 0,
                'reviews_count'    => 0,
            ]);
            // kolom di bawah tidak ada di $fillable, diisi langsung (sama seperti AdminProductController)
            $product->pack_size  = $packSize;
            $product->pack_price = $packPrice;
            $product->created_at = now()->subMinutes($i); // supaya "Latest Products" punya urutan
            $product->save();

            $product->categories()->attach($categories[$category]->id);
        }

        // lokasi rak contoh (bisa diubah lewat Admin > Kelola Produk)
        $this->call(ProductLocationSeeder::class);
    }
}
