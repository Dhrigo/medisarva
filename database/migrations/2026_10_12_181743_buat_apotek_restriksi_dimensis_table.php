<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Dimensi restriksi tambahan: jenis kelamin dan usia pasien.
 *
 * N-60.9 menyebut mesin restriksi 7 dimensi SIMGOS. Dua dimensi yang belum
 * tampil pada tabel sebelumnya (hari dan variabel: formularium-diagnosis-DPJP)
 * ditaruh di sini: jenis kelamin dan rentang usia. Contoh: obat kontrasepsi
 * hanya boleh diberikan ke pasien perempuan, obat anak usia maksimum 12 tahun.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('apotek_restriksi_dimensis', function (Blueprint $table) {
            $table->id();

            $table->string('kode_barang', 100);

            // jenis_kelamin | usia
            $table->string('dimensi', 20);

            // Nilai untuk dimensi jenis_kelamin.
            $table->enum('jenis_kelamin', ['L', 'P'])->nullable();

            // Nilai untuk dimensi usia: rentang inklusif.
            $table->unsignedTinyInteger('usia_min')->nullable();
            $table->unsignedTinyInteger('usia_max')->nullable();

            $table->string('catatan', 500)->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->index(['kode_barang', 'aktif'], 'apotek_restriksi_dimensi_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('apotek_restriksi_dimensis');
    }
};
