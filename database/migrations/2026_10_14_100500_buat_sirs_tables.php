<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel antrean pelaporan SIRS + indikator hunian harian (BOR).
 *
 * Hunian dihitung ulang dari tabel tempat tidur ranap yang sudah ada
 * (`rawat_inap_tempat_tidurs`); migrasi ini tidak membuat tabel kamar baru.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('laporan_sirs', function (Blueprint $table) {
            $table->id();
            $table->string('jenis', 20);
            $table->string('periode', 7);
            $table->json('payload')->nullable();
            $table->string('status', 20)->default('draf');
            $table->text('response')->nullable();
            $table->unsignedBigInteger('dibuat_oleh')->nullable();
            $table->timestamps();

            $table->unique(['jenis', 'periode'], 'laporan_sirs_jenis_periode_uq');
        });

        Schema::create('sirs_indikators', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal')->unique('sirs_indikator_tanggal_uq');
            $table->integer('total_bed')->default(0);
            $table->integer('terisi')->default(0);
            $table->integer('masuk')->default(0);
            $table->integer('keluar')->default(0);
            $table->integer('mati')->default(0);
            $table->decimal('bor', 5, 2)->nullable();
            $table->decimal('alos', 5, 2)->nullable();
            $table->decimal('toi', 5, 2)->nullable();
            $table->decimal('bto', 5, 2)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sirs_indikators');
        Schema::dropIfExists('laporan_sirs');
    }
};
