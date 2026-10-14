<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mutasi ruang dan tarif kamar rawat inap.
 *
 * Mutasi mencatat perpindahan kamar sebagai string (kamar_asal/kamar_tujuan)
 * agar tetap bisa dicatat walau master kamar berubah; tarif kamar menyimpan
 * tarif per hari per pasangan [nama_ruang, kelas] secara idempoten.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mutasi_ruangs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('pendaftaran_id')->nullable();
            $table->unsignedBigInteger('pasien_id')->nullable();
            $table->string('kamar_asal', 60)->nullable();
            $table->string('kamar_tujuan', 60);
            $table->string('kelas_asal', 10)->nullable();
            $table->string('kelas_tujuan', 10)->nullable();
            $table->date('tanggal');
            $table->string('alasan', 255)->nullable();
            $table->unsignedBigInteger('dibuat_oleh')->nullable();
            $table->timestamps();

            $table->index('pendaftaran_id', 'mutasi_ruang_pendaftaran_idx');
            $table->index('pasien_id', 'mutasi_ruang_pasien_idx');
            $table->index('tanggal', 'mutasi_ruang_tanggal_idx');
        });

        Schema::create('tarif_kamars', function (Blueprint $table) {
            $table->id();
            $table->string('kode_kamar', 30)->nullable();
            $table->string('nama_ruang', 100);
            $table->string('kelas', 10);
            $table->decimal('tarif_per_hari', 14, 2);
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->unique(['nama_ruang', 'kelas'], 'tarif_kamar_ruang_kelas_uq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tarif_kamars');
        Schema::dropIfExists('mutasi_ruangs');
    }
};
