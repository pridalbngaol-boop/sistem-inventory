<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('locations', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('warehouse', 100);   // nama gudang
            $table->string('rack', 50);         // nama rak
            $table->unsignedInteger('capacity')->default(0);
            $table->string('description')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('warehouse');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('locations');
    }
};