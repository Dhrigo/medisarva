<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * SEP BPJS: surat eligibilitas peserta untuk ranap dan rajal.
 *
 * Tetap lokal dulu: kolom status_bridging menandai antrean kirim ke
 * bridging BPJS (menunggu/terkirim/sukses/gagal) tanpa memanggil
 * transport HTTP apa pun. Status alur: draf, terbit, hapus.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bpjs_seps', function (Blueprint $table) {
            $table->id();

            $table->string('no_sep', 20)->unique('bpjs_sep_no_sep_uq');
            $table->string('no_kartu', 16);
            $table->string('no_rm', 20)->nullable();
            $table->string('nama_pasien', 150);
            $table->date('tanggal_sep');
            $table->enum('jenis_pelayanan', ['ranap', 'rajal']);

            $table->string('kelas_rawat', 10)->nullable();
            $table->string('kode_diagnosa', 10)->nullable();
            $table->string('kode_poli', 10)->nullable();
            $table->string('kode_dokter', 20)->nullable();

            $table->string('status', 20)->default('draf');
            $table->string('status_bridging', 20)->default('menunggu');
            $table->text('catatan')->nullable();
            $table->unsignedBigInteger('dibuat_oleh')->nullable();

            $table->timestamps();

            $table->index('no_kartu', 'bpjs_sep_no_kartu_idx');
            $table->index('tanggal_sep', 'bpjs_sep_tanggal_sep_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bpjs_seps');
    }
};
