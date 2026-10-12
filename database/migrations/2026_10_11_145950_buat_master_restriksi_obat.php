<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Master aturan yang membatasi penggunaan obat.
 *
 * SIMGOS menyimpan aturan ini di `master.retriksi_antibiotik_farmasi` yang
 * hanya menyimpan satu jenis aturan, yaitu antibiotik. Apps Clinic memisahkannya
 * berdasarkan bentuk aturan agar dapat ditinjau dan diizinkan secara terpisah.
 *
 * Tabel ini sengaja tidak memakai foreign key ke master barang karena nama
 * barang berbeda antar instalasi dan bridging. Rujukan memakai kode barang
 * tekstual agar master barang dapat diganti tanpa merusak aturan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('apotek_restriksi_hari', function (Blueprint $table) {
            $table->id();

            // Kode barang dari master barang instalasi ini.
            $table->string('kode_barang', 100);

            // 1 = Senin sampai 7 = Minggu, mengikuti ISO-8601.
            $table->unsignedTinyInteger('hari');

            $table->string('catatan', 500)->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            // Satu barang hanya boleh punya satu aturan untuk hari yang sama.
            $table->unique(['kode_barang', 'hari'], 'apotek_restriksi_hari_unik');
        });

        Schema::create('apotek_restriksi_variabel', function (Blueprint $table) {
            $table->id();

            $table->string('kode_barang', 100);

            // Tingkat formularium minimal: 1, 2, atau 3.
            $table->unsignedTinyInteger('formularium')->nullable();

            // Kode diagnosis ICD-10 yang mengizinkan obat ini.
            $table->json('diagnosis')->nullable();

            // Kode dokter yang boleh meresepkan obat ini.
            $table->json('dpjp')->nullable();

            $table->string('catatan', 500)->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->index('kode_barang', 'apotek_restriksi_variabel_barang_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('apotek_restriksi_variabel');
        Schema::dropIfExists('apotek_restriksi_hari');
    }
};
