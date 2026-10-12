<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Antrean pelaporan Kemenkes: SIRS (RL), SIRANAP, SITB, SISRUTE, RSOnline.
 *
 * SIMGOS menaruh 27 tabel RL `kemkes-sirs/rl*` plus sub-layanan terpisah dan
 * membiarkan writeLog false. Apps Klinik menyatukannya pada satu tabel antrean
 * pelaporan; isi payload dibangun dari data lokal saat kirim, bukan disimpan
 * ganda.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kemkes_laporan_antreans', function (Blueprint $table) {
            $table->id();

            // sirs | siranap | sitb | sisrute | rsonline
            $table->enum('sistem', ['sirs', 'siranap', 'sitb', 'sisrute', 'rsonline']);

            // Kode laporan: rl_1_2, rl_3_a, rl_5_4, antrean_harian, dsb.
            $table->string('jenis', 60);

            $table->date('periode_awal');
            $table->date('periode_akhir')->nullable();

            // menunggu | terkirim | gagal_permanen
            $table->enum('status_request', ['menunggu', 'terkirim', 'gagal_permanen'])
                ->default('menunggu');

            $table->json('payload')->nullable();
            $table->json('respons')->nullable();

            $table->unsignedInteger('kode_http')->nullable();
            $table->dateTime('kirim_pada')->nullable();
            $table->unsignedTinyInteger('percobaan')->default(0);

            $table->unsignedBigInteger('buat_oleh')->nullable();

            $table->timestamps();

            $table->unique(
                ['sistem', 'jenis', 'periode_awal', 'periode_akhir'],
                'kemkes_laporan_periode_uq',
            );
            $table->index(['status_request', 'sistem'], 'kemkes_laporan_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kemkes_laporan_antreans');
    }
};
