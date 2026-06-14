<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('retur_masuk', function (Blueprint $table) {
            $table->id();
            $table->string('no_retur', 50)->unique();
            $table->foreignId('customer_id')->constrained('customer')->onDelete('restrict');
            $table->foreignId('gudang_id')->constrained('gudang')->onDelete('restrict');
            $table->date('tanggal');
            $table->text('alasan')->nullable();
            $table->enum('status',['draft', 'diterima', 'selesai'])->default('draft');
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('retur_masuk');
    }
};
