<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Kolom "price" tetap = harga per PCS. Pack = bundel isi beberapa pcs dengan harga sendiri.
        // Stok tetap dihitung dalam pcs: menjual 1 pack mengurangi stok sebanyak pack_size pcs.
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedInteger('pack_price')->nullable()->after('price');      // Rupiah per pack (null = tidak dijual per pack)
            $table->unsignedSmallInteger('pack_size')->nullable()->after('pack_price'); // isi pcs per pack
        });

        // Kolom "unit" dari versi sebelumnya sudah digantikan oleh pcs/pack di atas
        if (Schema::hasColumn('products', 'unit')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('unit');
            });
        }
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['pack_price', 'pack_size']);
        });
    }
};
