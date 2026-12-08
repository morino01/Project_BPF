<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Satu laci kas = satu shift berjalan pada satu waktu. Kas seharusnya = kas awal + penjualan tunai - pengeluaran tunai.
        Schema::create('shifts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();             // kasir yang membuka
            $table->timestamp('opened_at');
            $table->unsignedInteger('opening_cash');                                      // uang di laci saat dibuka
            $table->unsignedInteger('previous_closing_cash')->nullable();                // kas akhir shift sebelumnya (untuk cek serah terima)
            $table->timestamp('closed_at')->nullable()->index();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('closing_cash')->nullable();                          // uang fisik hasil hitung saat ditutup
            $table->unsignedInteger('cash_sales')->nullable();                            // snapshot saat ditutup
            $table->unsignedInteger('cash_expenses')->nullable();                         // snapshot saat ditutup
            $table->integer('expected_cash')->nullable();                                 // kas seharusnya (snapshot)
            $table->integer('difference')->nullable();                                    // closing - expected (negatif = kurang)
            $table->string('note', 200)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shifts');
    }
};
