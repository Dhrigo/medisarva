<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Master aturan frekuensi resep dan master penjamin farmasi.
 *
 * Aturan frekuensi meniru entri frekuensi SIMKES (mis. `3x1/hari`) dengan
 * tipe harian/sepekan/intermiten/kondisional. Master penjamin farmasi
 * menampung margin tiap penjamin, daftar ruangan kelas penjamin, dan jenis
 * peserta penjamin yang semuanya membawa SK sebagai dasar penetapan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('master_frekuensi_aturan_reseps_kategoris', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 60);
            $table->timestamps();

            $table->unique('nama', 'frekuensi_kategori_nama_uq');
        });

        Schema::create('master_frekuensi_aturan_reseps', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 150);
            $table->enum('tipe', ['harian', 'sepekan', 'intermiten', 'kondisional']);
            $table->integer('interval_jam')->nullable();
            $table
                ->foreignId('kategori_id')
                ->nullable()
                ->constrained('master_frekuensi_aturan_reseps_kategoris')
                ->cascadeOnDelete();
            $table->timestamps();

            $table->unique('nama', 'frekuensi_resep_nama_uq');
        });

        Schema::create('master_margin_penjamin_farmasis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penjamin_id')->constrained('penjamins')->cascadeOnDelete();
            $table->decimal('margin_percent', 7, 2);
            $table->string('nomor_sk', 100)->nullable();
            $table->date('tanggal_sk')->nullable();
            $table->timestamps();

            $table->unique('penjamin_id', 'margin_farmasi_penjamin_uq');
        });

        Schema::create('master_penjamin_ruangans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penjamin_id')->constrained('penjamins')->cascadeOnDelete();
            $table->string('ruangan', 120);
            $table->unsignedTinyInteger('kelas_rawat')->nullable();
            $table->string('nomor_sk', 100)->nullable();
            $table->date('tanggal_sk')->nullable();
            $table->timestamps();

            $table->unique(['penjamin_id', 'ruangan', 'kelas_rawat'], 'penjamin_ruangan_uq');
        });

        Schema::create('master_jenis_peserta_penjamins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penjamin_id')->constrained('penjamins')->cascadeOnDelete();
            $table->string('jenis', 60);
            $table->string('nomor_sk', 100)->nullable();
            $table->date('tanggal_sk')->nullable();
            $table->timestamps();

            $table->unique(['penjamin_id', 'jenis'], 'jenis_peserta_penjamin_uq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('master_jenis_peserta_penjamins');
        Schema::dropIfExists('master_penjamin_ruangans');
        Schema::dropIfExists('master_margin_penjamin_farmasis');
        Schema::dropIfExists('master_frekuensi_aturan_reseps');
        Schema::dropIfExists('master_frekuensi_aturan_reseps_kategoris');
    }
};
