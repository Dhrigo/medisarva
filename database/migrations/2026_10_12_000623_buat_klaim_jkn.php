<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Klaim JKN dengan empat basis biaya plus kabupaten top-up.
 *
 * SIMGOS mengisi keempat nilai ini hanya dari respons Monitoring BPJS; analisis
 * menyarankan nilai grouper RS ikut disaat grouping. Kolom status memuat alur
 * 1 proses verifikasi, 2 pending, 3 klaim.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bpjs_klaims', function (Blueprint $table) {
            $table->id();

            $table->string('no_sep', 30)->unique('bpjs_klaim_sep_uq');
            $table->string('no_fpk', 30)->nullable();

            $table->string('no_kartu', 20)->nullable();
            $table->string('nama_peserta', 191)->nullable();
            $table->string('no_rm', 30)->nullable();

            $table->unsignedTinyInteger('kelas_rawat')->nullable();
            $table->string('poli', 30)->nullable();
            $table->string('tgl_sep', 20)->nullable();
            $table->string('tgl_pulang', 20)->nullable();

            $table->string('jenis_pelayanan', 20)->nullable();

            // kode/nama CBG dari BPJS.
            $table->string('inacbg_kode', 50)->nullable();
            $table->string('inacbg_nama', 191)->nullable();

            // Empat basis biaya.
            $table->decimal('biaya_pengajuan', 14, 2)->default(0);
            $table->decimal('biaya_setujui', 14, 2)->default(0);
            $table->decimal('biaya_tarif_grouper', 14, 2)->default(0);
            $table->decimal('biaya_tarif_rs', 14, 2)->default(0);
            $table->decimal('biaya_topup', 14, 2)->default(0);

            // 1 proses verifikasi, 2 pending, 3 klaim.
            $table->unsignedTinyInteger('status')->default(1);
            $table->unsignedBigInteger('oleh')->nullable();

            $table->timestamps();

            $table->index('status', 'bpjs_klaim_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bpjs_klaims');
    }
};
