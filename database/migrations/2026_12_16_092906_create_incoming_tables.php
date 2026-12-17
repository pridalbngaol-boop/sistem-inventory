<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Header transaksi barang masuk
        Schema::create('incoming_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_no', 20)->unique();      // BM-2026-0001
            $table->date('transaction_date');
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers');
            $table->string('document_no', 50)->nullable();       // no. surat jalan
            $table->text('notes')->nullable();
            $table->string('status', 10)->default('draft');      // draft | final
            $table->foreignId('user_id')->constrained('users');
            $table->timestamps();

            $table->index(['transaction_date', 'status']);
        });

        // Detail barang yang masuk
        Schema::create('incoming_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('incoming_transaction_id')->constrained('incoming_transactions')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('items');
            $table->foreignId('location_id')->constrained('locations');
            $table->unsignedInteger('quantity');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('incoming_details');
        Schema::dropIfExists('incoming_transactions');
    }
};