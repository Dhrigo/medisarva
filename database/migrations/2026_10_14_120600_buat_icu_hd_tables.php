<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Penilaian ICU dan jadwal hemodialisa memakai ruang master layanan khusus.
 *
 * icu_penilaians mencatat skor 0-100 beserta kategori yang dihitung server
 * (ringan/sedang/berat) dan penanda ventilator. hd_jadwals mencatat sesi
 * 1-3 per pasien per tanggal dengan status terjadwal/selesai/batal.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('icu_penilaians', function (Blueprint $table) {
            $table->id();
            $table->foreignId('layanan_id')->nullable()->constrained('layanan_khususes')->nullOnDelete();
            $table->unsignedBigInteger('pasien_id')->index('icu_penilaians_pasien_idx');
            $table->date('tanggal');
            $table->boolean('ventilator')->default(false);
            $table->unsignedInteger('skor');
            $table->string('kategori', 20);
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->index(['layanan_id', 'tanggal'], 'icu_penilaian_layanan_tanggal_idx');
        });

        Schema::create('hd_jadwals', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('pasien_id')->index('hd_jadwals_pasien_idx');
            $table->foreignId('layanan_id')->nullable()->constrained('layanan_khususes')->nullOnDelete();
            $table->date('tanggal');
            $table->unsignedInteger('sesi');
            $table->string('status', 20)->default('terjadwal');
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->unique(['pasien_id', 'tanggal', 'sesi'], 'hd_jadwal_unik');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hd_jadwals');
        Schema::dropIfExists('icu_penilaians');
    }
};
