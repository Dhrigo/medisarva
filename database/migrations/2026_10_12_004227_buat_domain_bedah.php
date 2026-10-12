<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Domain bedah dan anasthesi.
 *
 * Meniru analisis SIMGOS (node-30.7) dengan perbaikan:
 * - DURASI dihitung server, bukan diisi manual
 * - state machine status: dijadwalkan, dalam_proses, selesai, batal
 * - implan tetap dengan nomor seri
 * - BAEP 8 tabel menjadi satu tabel dengan jenis enum
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('operasis', function (Blueprint $table) {
            $table->id();

            $table->foreignId('pendaftaran_id')->constrained('pendaftarans', 'id', 'op_pendaftaran_fk')->cascadeOnDelete();
            $table->foreignId('pasien_id')->nullable()->constrained('pasiens', 'id', 'op_pasien_fk')->nullOnDelete();

            // Tim bedah.
            $table->unsignedBigInteger('operator')->nullable();
            $table->unsignedBigInteger('asisten_operator')->nullable();
            $table->unsignedBigInteger('operator_anastesi')->nullable();

            $table->string('jenis_operasi', 50)->nullable();
            $table->string('golongan_operasi', 20)->nullable();

            $table->string('nama_operasi', 200);

            $table->dateTime('tanggal_mulai');
            $table->dateTime('tanggal_selesai')->nullable();

            $table->unsignedInteger('durasi_menit')->nullable();

            $table->text('pre_bedah')->nullable();
            $table->text('pasca_bedah')->nullable();
            $table->text('laporan_operasi')->nullable();
            $table->text('komplikasi')->nullable();

            // Implant yang tertanam beserta nomor seri; wajib tercatat.
            $table->boolean('menggunakan_implan')->default(false);
            $table->string('jenis_implan', 100)->nullable();
            $table->string('nama_implan', 191)->nullable();
            $table->string('no_seri_implan', 100)->nullable();

            $table->unsignedTinyInteger('perdarahan')->nullable();

            // dijadwalkan | dalam_proses | selesai | batal
            $table->string('status', 30)->default('dijadwalkan');

            $table->unsignedBigInteger('dibuat_oleh')->nullable();
            $table->unsignedBigInteger('diverifikasi_oleh')->nullable();
            $table->dateTime('diverifikasi_pada')->nullable();

            $table->timestamps();

            $table->index('status', 'operasis_status_idx');
            $table->index('pendaftaran_id', 'operasis_pendaftaran_idx');
        });

        Schema::create('protokol_intervensi_baeps', function (Blueprint $table) {
            $table->id();

            $table->foreignId('pendaftaran_id')->constrained('pendaftarans', 'id', 'baep_pendaftaran_fk')->cascadeOnDelete();
            $table->foreignId('pasien_id')->nullable()->constrained('pasiens', 'id', 'baep_pasien_fk')->nullOnDelete();

            // Depresi | Disfagia | Insomnia | Kecemasan | Kognitif | Motorik | Sensorik | Protokol Stimulasi
            $table->string('jenis', 40);

            $table->text('detail')->nullable();
            $table->unsignedBigInteger('oleh')->nullable();

            $table->timestamps();

            $table->index(['pendaftaran_id', 'jenis'], 'baep_pendaftaran_jenis_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('protokol_intervensi_baeps');
        Schema::dropIfExists('operasis');
    }
};
