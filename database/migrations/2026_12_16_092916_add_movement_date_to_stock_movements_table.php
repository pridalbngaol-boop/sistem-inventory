<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->date('movement_date')->nullable()->after('type');
        });

        // Isi data lama (saldo awal) dengan tanggal pembuatannya
        DB::table('stock_movements')->whereNull('movement_date')
            ->update(['movement_date' => DB::raw('DATE(created_at)')]);
    }

    public function down(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropColumn('movement_date');
        });
    }
};