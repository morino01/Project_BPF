<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Satu tanggal kedaluwarsa per produk (tanpa batch). Kosong = barang tidak punya masa kedaluwarsa.
        Schema::table('products', function (Blueprint $table) {
            $table->date('expiry_date')->nullable()->after('storage_location')->index();
        });

        // Alasan pengurangan stok berupa pilihan (damaged | expired | lost | mistake), supaya kerugian bisa dihitung.
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->string('reason', 20)->nullable()->after('type');
        });
    }

    public function down(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropColumn('reason');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['expiry_date']);
            $table->dropColumn('expiry_date');
        });
    }
};
