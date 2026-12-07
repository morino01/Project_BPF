<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Akun admin contoh.  Jalankan:  php artisan db:seed --class=AdminSeeder
 * GANTI password-nya sebelum dipakai sungguhan.
 */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        // "role" sengaja tidak masuk $fillable di model User, jadi diisi lewat forceFill
        $admin = User::firstOrNew(['email' => 'admin@ogani.test']);

        $admin->forceFill([
            'name'     => 'Admin Ogani',
            'password' => 'password', // di-hash otomatis oleh cast di model User
            'role'     => 'admin',
        ])->save();
    }
}
