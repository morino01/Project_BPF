<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tagihan ke supplier + jatuh tempo, supaya pemilik tidak perlu mengingat jadwalnya.
        Schema::create('supplier_bills', function (Blueprint $table) {
            $table->id();
            $table->string('supplier_name', 100);
            $table->string('invoice_number', 50)->nullable();
            $table->unsignedInteger('amount');
            $table->date('due_date')->index();
            $table->string('note', 200)->nullable();
            $table->string('status', 10)->default('unpaid')->index();   // unpaid | paid
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_bills');
    }
};
