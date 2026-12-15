<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Akun kasir contoh.  Jalankan:  php artisan db:seed --class=KasirSeeder
 * GANTI password-nya sebelum dipakai sungguhan.
 */
class KasirSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'kasir@ogani.test'],
            ['name' => 'Kasir Ogani', 'password' => 'password'], // di-hash otomatis oleh cast di model User
        );
    }
}
