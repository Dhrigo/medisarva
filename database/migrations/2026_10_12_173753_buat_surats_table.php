<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Surat medis: sakit, sehat, kelahiran, opname, dan lembar transfer pasien.
 *
 * SIMGOS memakai tabel terpisah SuratSakit/SuratSehat/SuratKelahiran/SuratOpname
 * dengan skema yang berulang. Apps Klinik memakai satu tabel dengan jenis enum
 * dan isi detail JSON (pola MDI) supaya penambah surat baru tidak menuntut tabel
 * dan kontroler baru.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('surats', function (Blueprint $table) {
            $table->id();

            $table->string('nomor', 30)->unique('surat_nomor_uq');

            $table->foreignId('pendaftaran_id')
                ->constrained('pendaftarans')
                ->cascadeOnDelete();

            // sakit | sehat | kelahiran | opname | transfer
            $table->enum('jenis', ['sakit', 'sehat', 'kelahiran', 'opname', 'transfer']);

            $table->dateTime('tanggal');

            // Isi spesifik per jenis: hari sakit, diagnosis, data bayi, dsb.
            $table->json('detail');

            $table->unsignedBigInteger('petugas')->nullable();

            $table->timestamps();

            // Satu surat per jenis per kunjungan.
            $table->unique(['pendaftaran_id', 'jenis'], 'surat_kunjungan_jenis_uq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('surats');
    }
};
