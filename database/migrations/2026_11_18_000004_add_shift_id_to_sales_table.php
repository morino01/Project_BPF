<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Setiap penjualan baru tertaut ke shift yang sedang berjalan. Penjualan lama dibiarkan kosong (null).
        // Sengaja tanpa foreign key supaya aman di MySQL maupun SQLite saat mengubah tabel yang sudah ada.
        Schema::table('sales', function (Blueprint $table) {
            $table->unsignedBigInteger('shift_id')->nullable()->after('user_id')->index();
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropColumn('shift_id');
        });
    }
};
