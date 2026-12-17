<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Catatan mutasi stok antar lokasi
        Schema::create('stock_transfers', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_no', 20)->unique();   // TR-2026-0001
            $table->date('transaction_date');
            $table->foreignId('item_id')->constrained('items');
            $table->foreignId('from_location_id')->constrained('locations');
            $table->foreignId('to_location_id')->constrained('locations');
            $table->unsignedInteger('quantity');
            $table->string('notes')->nullable();
            $table->foreignId('user_id')->constrained('users');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_transfers');
    }
};