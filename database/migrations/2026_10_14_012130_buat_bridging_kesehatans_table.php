<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Watcher kesehatan bridging (pola Omega http_bridging_watcher).
 *
 * Tiap baris = satu hasil pemeriksaan konektivitas sebuah sistem. Hanya
 * status terakhir per sistem yang dibaca halaman; riwayat lama boleh
 * dipangkas berkala agar tabel tetap ramping.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bridging_kesehatans', function (Blueprint $table) {
            $table->id();
            $table->string('sistem', 30);
            $table->string('endpoint', 191)->nullable();
            $table->string('status', 25)->default('belum_dikonfigurasi');
            $table->unsignedSmallInteger('kode_http')->nullable();
            $table->unsignedInteger('latency_ms')->nullable();
            $table->string('pesan', 255)->nullable();
            $table->timestamp('diperiksa_pada')->nullable();
            $table->timestamps();

            $table->index(['sistem', 'diperiksa_pada'], 'bridging_kesehatan_sistem_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bridging_kesehatans');
    }
};
