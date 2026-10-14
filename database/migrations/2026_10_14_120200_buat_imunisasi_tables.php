<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Imunisasi: jadwal IDAI 2024 dan riwayat pemberian vaksin.
 *
 * Jadwal menyimpan acuan usia minimal per dosis; riwayat mencatat pemberian
 * aktual mengacu SIMGOS tabel imunisasi_vaksin (kunjungan, jenis vaksin,
 * dosis, tanggal, usia, merk, batch, tempat, petugas, reaksi).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('imunisasi_jadwals', function (Blueprint $table) {
            $table->id();
            $table->string('vaksin', 40);
            $table->integer('dosis_ke');
            $table->integer('usia_bulan_min');
            $table->string('combo_grup', 40)->nullable();
            $table->string('keterangan', 255)->nullable();
            $table->timestamps();

            $table->unique(['vaksin', 'dosis_ke'], 'imunisasi_jadwal_vaksin_dosis_uq');
        });

        Schema::create('imunisasi_riwayats', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('pasien_id')->index();
            $table->foreignId('jadwal_id')->nullable()->constrained('imunisasi_jadwals')->nullOnDelete();
            $table->string('vaksin', 40);
            $table->integer('dosis_ke')->default(1);
            $table->date('tanggal');
            $table->integer('usia_bulan')->nullable();
            $table->string('merk', 100)->nullable();
            $table->string('no_batch', 50)->nullable();
            $table->string('tempat', 100)->nullable();
            $table->string('petugas', 100)->nullable();
            $table->text('reaksi')->nullable();
            $table->timestamps();

            $table->index(['pasien_id', 'tanggal'], 'imunisasi_riwayat_pasien_tanggal_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('imunisasi_riwayats');
        Schema::dropIfExists('imunisasi_jadwals');
    }
};
