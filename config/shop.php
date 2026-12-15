<?php

return [

    /* Nama toko: dipakai di judul halaman, logo teks (alt), dan footer panel. Ubah lewat .env: SHOP_NAME="Nama Toko" */
    'name' => env('SHOP_NAME', 'ATK Cendekia'),

    /*
     * Tampilkan "Lokasi rak" kepada pelanggan di halaman produk toko online?
     * Hanya lokasi rak display yang ditampilkan; lokasi area stok selalu internal (admin & kasir).
     * Ubah lewat .env:  SHOW_SHELF_TO_CUSTOMERS=true
     */
    'show_shelf_to_customers' => (bool) env('SHOW_SHELF_TO_CUSTOMERS', false),

];
