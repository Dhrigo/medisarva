<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Depo farmasi berdiri sendiri.
 *
 * Depo memiliki stok sendiri dan distribusi bersifat keluar dari depo.
 * Sengaja tidak menyentuh tabel gudang/apotek lain agar modul gudang
 * tidak terpengaruh perubahan di sini.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('depo_farmasis', function (Blueprint $table) {
            $table->id();

            $table->string('kode', 20)->unique();
            $table->string('nama', 120);
            $table->string('ruang', 100)->nullable();
            $table->boolean('aktif')->default(true);

            $table->timestamps();
        });

        Schema::create('depo_stoks', function (Blueprint $table) {
            $table->id();

            $table->foreignId('depo_id')
                ->constrained('depo_farmasis')
                ->cascadeOnDelete()
                ->index();

            $table->string('kode_barang', 50);
            $table->string('nama_barang', 150);
            $table->string('satuan', 20)->default('pcs');
            $table->decimal('qty', 14, 2)->default(0);

            $table->timestamps();

            $table->unique(['depo_id', 'kode_barang'], 'depo_stok_depo_barang_uq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('depo_stoks');
        Schema::dropIfExists('depo_farmasis');
    }
};
