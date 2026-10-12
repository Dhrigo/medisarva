<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rekonsiliasi obat pada tiga titik: admisi, discharge, dan transfer.
 *
 * Analisis N-30.10 menegaskan SIMGOS menawarkan enam endpoint rekonsiliasi
 * (admisi, discharge, transfer) dan ini wajib ditiru. Apps Klinik menegakkan
 * satu aturan tambahan: kunjungan rawat inap tidak boleh final discharge
 * tanpa rekonsiliasi discharge terisi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pelayanan_rekonsiliasi_obats', function (Blueprint $table) {
            $table->id();

            $table->foreignId('pendaftaran_id')
                ->constrained('pendaftarans')
                ->cascadeOnDelete();

            // admisi | discharge | transfer
            $table->enum('titik', ['admisi', 'discharge', 'transfer']);

            // Daftar obat: nama, dosis, rute, frekuensi, berlanjut (ya/tidak).
            $table->json('daftar');

            $table->text('catatan')->nullable();

            $table->unsignedBigInteger('dibuat_oleh')->nullable();

            $table->timestamps();

            $table->unique(['pendaftaran_id', 'titik'], 'rekonsiliasi_titik_uq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pelayanan_rekonsiliasi_obats');
    }
};
