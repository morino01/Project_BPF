<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Lokasi barang: rak display (tempat barang dipajang) dan area stok (gudang/belakang). Keduanya opsional.
        Schema::table('products', function (Blueprint $table) {
            $table->string('shelf_location', 60)->nullable()->after('stock');
            $table->string('storage_location', 60)->nullable()->after('shelf_location');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['shelf_location', 'storage_location']);
        });
    }
};
