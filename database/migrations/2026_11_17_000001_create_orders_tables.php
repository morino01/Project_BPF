<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pesanan dari pelanggan (checkout di toko online). Belum jadi penjualan sampai kasir memprosesnya.
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique();       // dibacakan ke kasir, mis. ORD-20261117-AB12C
            $table->string('token', 40)->unique();          // untuk tautan status pesanan pelanggan (tidak bisa ditebak)
            $table->string('customer_name', 100);
            $table->string('customer_phone', 20)->nullable();
            $table->string('note', 200)->nullable();
            $table->unsignedInteger('total');               // total saat dipesan (kasir tetap menghitung ulang dari harga terbaru)
            $table->string('status', 15)->default('pending')->index();   // pending | completed | cancelled
            $table->foreignId('sale_id')->nullable()->constrained()->nullOnDelete();     // penjualan hasil pesanan ini
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete(); // kasir yang memproses/membatalkan
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();
        });

        // Isi pesanan; nama & harga disalin saat checkout
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_name');
            $table->string('unit', 10)->default('pcs');     // pcs | pack
            $table->unsignedInteger('pcs_per_unit')->default(1);
            $table->unsignedInteger('price');               // harga per satuan setelah diskon
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('subtotal');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
