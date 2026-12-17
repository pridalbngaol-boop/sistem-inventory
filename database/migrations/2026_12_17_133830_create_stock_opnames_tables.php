<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Header stock opname
        Schema::create('stock_opnames', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_no', 20)->unique();          // SO-2026-001
            $table->date('opname_date');
            $table->string('warehouse', 100);                        // nama gudang yang dihitung
            $table->string('status', 10)->default('draft');          // draft | final
            $table->unsignedInteger('difference_count')->nullable(); // jumlah barang yang selisih
            $table->foreignId('user_id')->constrained('users');
            $table->timestamp('finalized_at')->nullable();
            $table->timestamps();

            $table->index(['warehouse', 'status']);
        });

        // Detail: satu baris per barang per lokasi
        Schema::create('stock_opname_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_opname_id')->constrained('stock_opnames')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('items');
            $table->foreignId('location_id')->constrained('locations');
            $table->integer('system_qty')->default(0);       // stok menurut sistem
            $table->integer('physical_qty')->nullable();     // stok hasil hitung fisik
            $table->integer('difference')->nullable();       // fisik - sistem
            $table->string('notes')->nullable();

            $table->unique(['stock_opname_id', 'item_id', 'location_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_opname_details');
        Schema::dropIfExists('stock_opnames');
    }
};