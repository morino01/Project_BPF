# Project BPF — ATK Cendekia

Aplikasi toko alat tulis kantor (ATK) dengan **toko online** untuk pelanggan, **kasir (POS)** untuk transaksi di toko, dan **panel admin** untuk mengelola produk, stok, tagihan supplier, pengeluaran, shift, dan laporan penjualan. Dibangun dengan Laravel dan tema [Ogani](https://colorlib.com/wp/template/ogani/).

## Fitur

- **Toko online** — katalog produk per kategori, keranjang, checkout pesanan
- **Kasir** — transaksi tunai/QRIS/transfer, satuan pcs & pack, uang pas & kembalian, pesanan online, riwayat, cetak struk
- **Shift kasir** — buka/tutup shift dan rekap kas
- **Admin** — produk, stok & riwayat perubahan stok, tanggal kedaluwarsa, tagihan supplier, pengeluaran, arus kas (ekspor CSV), pembatalan transaksi (void), akun kasir

## Kebutuhan

- PHP 8.3+
- Composer
- MySQL
- Node.js & npm (hanya jika ingin menjalankan Vite)

## Instalasi

```bash
git clone https://github.com/morino01/Project_BPF.git
cd Project_BPF

composer install
cp .env.example .env
php artisan key:generate
```

Buat database kosong (default: `ATK_Cendika`), sesuaikan `DB_*` di file `.env`, lalu:

```bash
php artisan migrate
php artisan db:seed                              # produk contoh
php artisan db:seed --class=AdminSeeder          # akun admin
php artisan db:seed --class=KasirSeeder          # akun kasir
php artisan serve
```

Buka http://localhost:8000.

## Akun awal

| Peran | Email              | Password   |
|-------|--------------------|------------|
| Admin | admin@ogani.test   | `password` |
| Kasir | kasir@ogani.test   | `password` |

> **Ganti password ini** sebelum dipakai sungguhan.

## Konfigurasi toko

Atur lewat `.env`:

```env
SHOP_NAME="ATK Cendekia"
SHOW_SHELF_TO_CUSTOMERS=false
```

## Menjalankan test

```bash
php artisan test
```

## Lisensi

Kode aplikasi bebas dipakai untuk keperluan belajar. Tema Ogani milik Colorlib; Laravel berlisensi [MIT](https://opensource.org/licenses/MIT).
