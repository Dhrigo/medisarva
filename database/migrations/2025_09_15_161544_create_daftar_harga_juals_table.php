<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daftar_harga_juals', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('kode_obat_alkes', 255);
            $table->string('nama_obat_alkes', 255);
            $table->string('harga_dasar', 255);
            $table->string('harga_jual_1', 255)->nullable();
            $table->string('harga_jual_2', 255)->nullable();
            $table->string('harga_jual_3', 255)->nullable();
            $table->string('diskon', 255);
            $table->string('ppn', 255);
            $table->string('tanggal_obat_masuk', 255);
            $table->string('jenis', 255)->default('utama');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index(['kode_obat_alkes', 'jenis'], 'idx_kode_jenis');
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('daftar_harga_juals');
    }
};
