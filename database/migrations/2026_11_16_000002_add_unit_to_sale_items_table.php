<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Satuan yang dijual di baris transaksi (pcs/pack) + isi pcs-nya saat itu, disalin supaya struk lama tidak berubah.
        // Baris lama otomatis dianggap "pcs".
        Schema::table('sale_items', function (Blueprint $table) {
            $table->string('unit', 10)->default('pcs')->after('product_name');
            $table->unsignedInteger('pcs_per_unit')->default(1)->after('unit');
        });
    }

    public function down(): void
    {
        Schema::table('sale_items', function (Blueprint $table) {
            $table->dropColumn(['unit', 'pcs_per_unit']);
        });
    }
};
