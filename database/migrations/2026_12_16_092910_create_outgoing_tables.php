<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Header transaksi barang keluar
        Schema::create('outgoing_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_no', 20)->unique();      // BK-2026-0001
            $table->date('transaction_date');
            $table->string('destination', 100)->nullable();      // tujuan / unit peminta
            $table->string('request_no', 50)->nullable();        // no. permintaan
            $table->text('notes')->nullable();                   // keperluan
            $table->string('status', 10)->default('draft');      // draft | final
            $table->foreignId('user_id')->constrained('users');
            $table->timestamps();

            $table->index(['transaction_date', 'status']);
        });

        // Detail barang yang keluar
        Schema::create('outgoing_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outgoing_transaction_id')->constrained('outgoing_transactions')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('items');
            $table->foreignId('location_id')->constrained('locations');
            $table->unsignedInteger('quantity');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('outgoing_details');
        Schema::dropIfExists('outgoing_transactions');
    }
};