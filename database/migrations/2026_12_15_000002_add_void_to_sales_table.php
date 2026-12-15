<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Transaksi salah input tidak dihapus: ditandai BATAL (siapa, kapan, kenapa). Stok dikembalikan saat dibatalkan.
        // Tanpa foreign key supaya aman di MySQL maupun SQLite saat mengubah tabel yang sudah ada.
        Schema::table('sales', function (Blueprint $table) {
            $table->timestamp('voided_at')->nullable()->after('change_amount');
            $table->unsignedBigInteger('voided_by')->nullable()->after('voided_at');
            $table->string('void_reason', 150)->nullable()->after('voided_by');
            $table->index('voided_at');
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropIndex(['voided_at']);
            $table->dropColumn(['voided_at', 'voided_by', 'void_reason']);
        });
    }
};
