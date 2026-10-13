<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel payroll & kehadiran SDM.
 *
 * Payroll memakai periode bulanan yang dapat dikunci (`harga_lock`) agar
 * data gaji yang sudah ditutup tidak bisa diubah lagi. Setiap pempegajian
 * bersifat idempoten melalui `nomor` unik gabungan periode dan pegawai.
 *
 * Absensi mencatat satu baris per pegawai per hari (unik gabungan user dan
 * tanggal), sedangkan cuti menyimpan rentang tanggal dengan status berjalan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll_periodes', function (Blueprint $table) {
            $table->id();

            $table->date('periode');
            $table->boolean('harga_lock')->default(false);
            $table->string('catatan', 200)->nullable();

            $table->timestamps();

            $table->unique('periode', 'payroll_periode_uq');
        });

        Schema::create('jabatan_sdms', function (Blueprint $table) {
            $table->id();

            $table->string('nama', 120);

            $table->timestamps();

            $table->unique('nama', 'jabatan_sdm_nama_uq');
        });

        Schema::create('pegajian_gajis', function (Blueprint $table) {
            $table->id();

            $table->string('nomor', 40);

            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->foreignId('periode_id')
                ->constrained('payroll_periodes')
                ->cascadeOnDelete();

            $table->foreignId('jabatan_id')
                ->nullable()
                ->constrained('jabatan_sdms')
                ->nullOnDelete();

            $table->float('jumlah');
            $table->float('potongan')->default(0);
            $table->float('tunjangan')->default(0);

            $table->string('catatan')->nullable();

            $table->timestamps();

            $table->unique('nomor');
        });

        Schema::create('absensis', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->date('tanggal');
            $table->time('jam_masuk')->nullable();
            $table->time('jam_keluar')->nullable();

            // Kode status: hadir, izin, sakit, bolos.
            $table->string('status', 20);
            $table->string('catatan')->nullable();

            $table->timestamps();

            $table->unique(['user_id', 'tanggal'], 'absensi_user_tanggal_uq');
        });

        Schema::create('cutis', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->date('mulai');
            $table->date('selesai');
            $table->string('jenis', 60);
            $table->string('status', 30)->default('menunggu');

            $table->timestamps();

            $table->index('mulai');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cutis');
        Schema::dropIfExists('absensis');
        Schema::dropIfExists('pegajian_gajis');
        Schema::dropIfExists('jabatan_sdms');
        Schema::dropIfExists('payroll_periodes');
    }
};
