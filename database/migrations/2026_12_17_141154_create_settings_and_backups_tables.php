<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pengaturan aplikasi (pasangan kunci dan nilai)
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        // Riwayat backup database
        Schema::create('backups', function (Blueprint $table) {
            $table->id();
            $table->string('filename', 100);
            $table->unsignedBigInteger('size')->default(0);
            $table->string('type', 15);                 // manual | auto | pre_restore
            $table->string('status', 10);               // success | failed
            $table->string('error', 255)->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('backups');
        Schema::dropIfExists('settings');
    }
};