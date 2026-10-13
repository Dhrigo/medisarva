<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Modul Anjungan Mandiri (kiosk) pasien.
 *
 * anjungan_aksis menyimpan tiap aksi pemanggilan (loket, poli, apotek, lab),
 * anjungan_settingan_kv menyimpan konfigurasi layar kiosk berpasangan kunci-nilai.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('anjungan_aksis', function (Blueprint $table) {
            $table->id();
            $table->string('kode_panggil', 60)->unique('anjungan_kode_uq');
            $table->string('no_rm', 20)->nullable();
            $table->string('nama_pasien', 120)->nullable();
            $table->foreignId('poli_id')->nullable()->constrained('polis')->nullOnDelete();
            $table->string('jenis', 20); // loket | poli | apotek | lab
            $table->string('status', 15)->default('menunggu'); // menunggu | dipanggil | selesai | batal
            $table->string('antrian', 40)->nullable();
            $table->date('tanggal');
            $table->timestamp('waktu_dipanggil')->nullable();
            $table->timestamps();
            $table->index(['tanggal', 'status'], 'anjungan_aksis_tanggal_status_idx');
        });

        Schema::create('anjungan_settingan_kv', function (Blueprint $table) {
            $table->id();
            $table->string('kunci', 60)->unique('anjungan_settingan_kunci_uq');
            $table->text('nilai')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('anjungan_aksis');
        Schema::dropIfExists('anjungan_settingan_kv');
    }
};
