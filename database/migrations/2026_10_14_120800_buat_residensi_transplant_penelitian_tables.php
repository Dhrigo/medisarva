<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Modul residensi, transplantasi, dan penelitian.
 *
 * Residensi mencatat jadwal residen per unit dan tanggal beserta logbook
 * kegiatan yang diverifikasi pembimbing. Transplantasi mencatat antrean
 * penerima organ dengan pencocokan FIFO per organ dan golongan darah.
 * Penelitian mencatat judul, ketua, dan alur status draft ke selesai.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('residensi_jadwals', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('residen_id')->index();
            $table->unsignedBigInteger('pembimbing_id')->nullable()->index();
            $table->string('unit', 100);
            $table->date('tanggal');
            $table->string('status', 20)->default('terjadwal');
            $table->timestamps();

            $table->unique(['residen_id', 'tanggal', 'unit'], 'residensi_bentrok_unik');
        });

        Schema::create('residensi_logbooks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jadwal_id')->constrained('residensi_jadwals')->cascadeOnDelete();
            $table->text('kegiatan');
            $table->boolean('diverifikasi')->default(false);
            $table->unsignedBigInteger('diverifikasi_oleh')->nullable();
            $table->timestamps();

            $table->index('jadwal_id');
        });

        Schema::create('transplantasi_antrians', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('pasien_id')->index();
            $table->string('organ', 20);
            $table->string('gol_darah', 5)->nullable();
            $table->date('tanggal_daftar');
            $table->string('status', 20)->default('menunggu');
            $table->integer('prioritas')->default(0);
            $table->timestamps();

            $table->index(['organ', 'status']);
        });

        Schema::create('penelitians', function (Blueprint $table) {
            $table->id();
            $table->string('judul', 200);
            $table->unsignedBigInteger('ketua_id')->nullable()->index();
            $table->string('status', 20)->default('draft');
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penelitians');
        Schema::dropIfExists('transplantasi_antrians');
        Schema::dropIfExists('residensi_logbooks');
        Schema::dropIfExists('residensi_jadwals');
    }
};
