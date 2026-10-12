<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Skala penilaian (MDI: satu tabel untuk 18 skala).
 *
 * SIMGOS menyimpan 12+ tabel penilaian_* dengan kolom berulang (N-40).
 * Apps Klinik memakai satu tabel: jenis_skala + komponen JSON + skor yang
 * DIHITUNG SERVER. Skor dari klien tidak pernah diterima tao mengutip
 * temuan EWSS terverifikasi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pelayanan_penilaians', function (Blueprint $table) {
            $table->id();

            $table->foreignId('pendaftaran_id')
                ->constrained('pendaftarans')
                ->cascadeOnDelete();

            // Kelompok skala terdaftar pada App\Enums\JenisSkalaPenilaian
            // (morse, barthel, barthel_modifikasi, dekubitus, epfra, dst.).
            $table->string('jenis_skala', 40);

            // Jawaban per komponen: {KOMPONEN: nilai}.
            $table->json('komponen');

            // Dihitung server menurut aturan skala; NULL bila skala belum punya
            // aturan skor dan mewajibkan penjelasan klinis.
            $table->unsignedInteger('skor')->nullable();

            $table->text('kesimpulan')->nullable();

            $table->unsignedBigInteger('dibuat_oleh')->nullable();

            $table->timestamps();

            $table->unique(['pendaftaran_id', 'jenis_skala'], 'penilaian_kunjungan_jenis_uq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pelayanan_penilaians');
    }
};
