<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Setiap uang keluar dicatat di sini (siapa, berapa, untuk apa). Tidak dihapus: hanya bisa DIBATALKAN admin beserta alasannya.
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();                    // pencatat
            $table->foreignId('shift_id')->nullable()->constrained()->nullOnDelete();           // shift berjalan saat dicatat
            $table->foreignId('supplier_bill_id')->nullable()->constrained()->nullOnDelete();   // kalau berasal dari pembayaran tagihan supplier
            $table->string('category', 20);
            $table->string('source', 10)->default('cash');                                      // cash = kas laci | other = rekening/lainnya
            $table->unsignedInteger('amount');
            $table->string('note', 200);
            $table->timestamp('voided_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('void_reason', 150)->nullable();
            $table->timestamps();
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
    }
};
