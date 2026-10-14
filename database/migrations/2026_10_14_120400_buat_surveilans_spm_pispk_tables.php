<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel surveilans STP (SKDR 24 penyakit) + capaian SPM + PIS-PK
 * (12 indikator IKS keluarga) untuk program puskesmas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stp_penyakits', function (Blueprint $table): void {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->string('nama', 150);
            $table->string('kategori', 40);
            $table->integer('klb_ambang')->default(1);
            $table->timestamps();
        });

        Schema::create('stp_laporans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('penyakit_id')->constrained('stp_penyakits')->cascadeOnDelete();
            $table->integer('tahun');
            $table->integer('minggu_ke');
            $table->integer('suspek')->default(0);
            $table->integer('konfirmasi')->default(0);
            $table->boolean('klb')->default(false);
            $table->timestamps();

            $table->unique(['penyakit_id', 'tahun', 'minggu_ke'], 'stp_laporan_unik');
        });

        Schema::create('pis_pk_keluargas', function (Blueprint $table): void {
            $table->id();
            $table->string('no_kk', 20)->unique();
            $table->text('alamat')->nullable();
            $table->integer('jml_anggota')->default(0);
            $table->timestamps();
        });

        Schema::create('pis_pk_indikators', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('keluarga_id')->constrained('pis_pk_keluargas')->cascadeOnDelete();
            $table->string('kode', 10);
            $table->boolean('nilai')->default(false);
            $table->boolean('berlaku')->default(true);
            $table->timestamps();

            $table->unique(['keluarga_id', 'kode'], 'pispk_indikator_unik');
        });

        Schema::create('spm_capaians', function (Blueprint $table): void {
            $table->id();
            $table->string('indikator', 100);
            $table->float('target');
            $table->float('capaian');
            $table->string('periode', 7);
            $table->timestamps();

            $table->unique(['indikator', 'periode'], 'spm_capaian_unik');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spm_capaians');
        Schema::dropIfExists('pis_pk_indikators');
        Schema::dropIfExists('pis_pk_keluargas');
        Schema::dropIfExists('stp_laporans');
        Schema::dropIfExists('stp_penyakits');
    }
};
