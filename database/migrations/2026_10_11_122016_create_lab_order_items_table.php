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
        Schema::create('lab_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lab_order_id')->constrained('lab_orders')->cascadeOnDelete();

            // Satu item adalah satu jenis pemeriksaan dari bidang/sub-bidang.
            $table->string('nama', 150);
            $table->string('bidang', 150)->nullable();
            $table->string('sub_bidang', 150)->nullable();

            // Parameter yang diminta. Hasil diturunkan dari daftar ini.
            $table->json('parameter_ids')->nullable();

            $table->enum('status', ['menunggu', 'diambil', 'selesai'])->default('menunggu');

            $table->timestamps();

            $table->index(['lab_order_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lab_order_items');
    }
};
