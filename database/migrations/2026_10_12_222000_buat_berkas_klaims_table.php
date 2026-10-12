<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Berkas klaim JKN per bulan (N-80.7).
 *
 * SIMGOS memakai modul BerkasKlaim dengan kelengkapan per SEP. Apps Klinik
 * membangun jalurnya: satu baris berkas per bulan+jenis, menghimpun klaim
 * seqlipa JKN yang sudah ber-status klaim, dan menandai keterisian data
 * pendukung (lab/rad/pa/obat) agar antrean pengiriman dapat dipakai.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('berkas_klaims', function (Blueprint $table) {
            $table->id();

            $table->unsignedSmallInteger('tahun');
            $table->unsignedTinyInteger('bulan');

            // 1 = rawat inap, 2 = rawat jalan (meniru jenis BPJS).
            $table->unsignedTinyInteger('jenis_pelayanan');

            // terbuka | dikirim | diterima
            $table->string('status', 20)->default('terbuka');

            $table->unsignedInteger('jumlah_sep')->default(0);

            // Ringkasan keterisian pendukung untuk audit sebelum kirim.
            $table->json('kelengkapan')->nullable();

            $table->unsignedBigInteger('dikirim_oleh')->nullable();
            $table->dateTime('dikirim_pada')->nullable();

            $table->timestamps();

            $table->unique(['tahun', 'bulan', 'jenis_pelayanan'], 'berkas_klaim_periode_uq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('berkas_klaims');
    }
};
