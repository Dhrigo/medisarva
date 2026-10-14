<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Radioterapi (+ kedokteran nuklir) dan forensik/visum.
 *
 * radioterapi_jadwals mencatat tiap fraksi penyinaran per pasien; nomor fraksi
 * ditegakkan berurutan pada lapisan layanan, bukan pada basis data, agar pesan
 * galatnya bermakna klinis. visum_forensiks mencatat surat visum hidup/mati
 * dengan nomor surat unik; visum berstatus final terkunci dari perubahan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('radioterapi_jadwals', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('pasien_id')->index('radio_jadwal_pasien_idx');
            $table->date('tanggal');
            $table->integer('fraksi_ke');
            $table->float('dosis_gray');
            $table->string('jenis', 30)->default('eksternal');
            $table->string('status', 20)->default('terjadwal');
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->index(['pasien_id', 'tanggal'], 'radio_jadwal_pasien_tanggal_idx');
        });

        Schema::create('visum_forensiks', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 150);
            $table->string('no_identitas', 50)->nullable();
            $table->date('tanggal');
            $table->string('jenis', 20);
            $table->string('no_surat', 40)->unique('visum_no_surat_uq');
            $table->text('hasil')->nullable();
            $table->unsignedBigInteger('dokter_id')->nullable()->index('visum_dokter_idx');
            $table->string('status', 20)->default('draf');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visum_forensiks');
        Schema::dropIfExists('radioterapi_jadwals');
    }
};
