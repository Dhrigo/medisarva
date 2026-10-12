<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Penomoran dokumen terpusat (M-20.0 pembuat nomor SIMGOS).
 *
 * SIMGOS menaruh generator nomor per modul sehingga polanya berbeda-beda dan
 * tidak dapat diuji. Apps Klinik menyatukannya: satu tabel penghitung per jenis
 * dokumen per hari, dibaca atomik dengan kunci baris.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nomor_dokumens', function (Blueprint $table) {
            $table->id();

            // tagihan | piutang | deposit | surat_*
            $table->string('jenis', 40);

            // Penghitung direset per tanggal.
            $table->date('tanggal');

            $table->unsignedBigInteger('urut')->default(0);

            $table->unique(['jenis', 'tanggal'], 'nomor_dokumen_jenis_tanggal_uq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nomor_dokumens');
    }
};
