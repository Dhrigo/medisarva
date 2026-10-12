<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Domain obstetri, persalinan, dan KIPI.
 *
 * Meniru analisis SIMGOS pada bagian obstetri yang punya OBGYN json; Apps Klinik
 * menormalisasinya menjadi kolom terstruktur agar bisa diindeks dan dilaporkan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('obstetri_pemeriksaans', function (Blueprint $table) {
            $table->id();

            $table->foreignId('pendaftaran_id')->constrained('pendaftarans', 'id', 'obst_pendaftaran_fk')->cascadeOnDelete();
            $table->foreignId('pasien_id')->nullable()->constrained('pasiens', 'id', 'obst_pasien_fk')->nullOnDelete();

            $table->unsignedTinyInteger('usia_gestasi_minggu')->nullable();
            $table->string('metode_rencana_lahir', 30)->nullable();
            $table->unsignedTinyInteger('gravidah')->nullable();
            $table->unsignedTinyInteger('paritas')->nullable();

            $table->unsignedSmallInteger('detak_jantung_janin')->nullable();
            $table->string('posisi_janin', 30)->nullable();
            $table->text('catatan')->nullable();

            $table->unsignedBigInteger('oleh')->nullable();
            $table->timestamps();

            $table->index('pendaftaran_id', 'obstetri_pendaftaran_idx');
        });

        Schema::create('persalinans', function (Blueprint $table) {
            $table->id();

            $table->foreignId('pendaftaran_id')->constrained('pendaftarans', 'id', 'persalinan_pendaftaran_fk')->cascadeOnDelete();
            $table->foreignId('pasien_id')->nullable()->constrained('pasiens', 'id', 'persalinan_pasien_fk')->nullOnDelete();

            // Cara persalinan: spontan, rawat_inap, operasi_sectio_caesarea
            $table->string('cara', 30)->nullable();

            $table->dateTime('tanggal_persalinan');
            $table->unsignedTinyInteger('umur_gestasi_minggu')->nullable();

            $table->string('penyulit_maternal', 191)->nullable();
            $table->string('penyulit_neonatal', 191)->nullable();

            $table->unsignedBigInteger('oleh')->nullable();
            $table->timestamps();

            $table->index('pendaftaran_id', 'persalinan_pendaftaran_idx');
        });

        Schema::create('kelahirans', function (Blueprint $table) {
            $table->id();

            $table->foreignId('persalinan_id')->constrained('persalinans', 'id', 'kelahiran_persalinan_fk')->cascadeOnDelete();

            $table->string('nama_bayi', 191);
            $table->enum('jenis_kelamin', ['L', 'P']);
            $table->unsignedTinyInteger('panjang_cm')->nullable();
            $table->unsignedTinyInteger('berat_gram')->nullable();
            $table->string('astat_bayi', 10)->nullable();
            $table->string('nama_ayah', 191)->nullable();
            $table->string('nama_ibu', 191)->nullable();

            $table->timestamps();

            $table->index('persalinan_id', 'kelahiran_persalinan_idx');
        });

        Schema::create('kipis', function (Blueprint $table) {
            $table->id();

            $table->string('no_kartu', 30)->nullable();
            $table->string('nama_ank', 191)->nullable();

            $table->string('jenis_vaksin', 50);
            $table->dateTime('tanggal_imunisasi');

            // Ringan|Serius|Berat — sesuai standar KIPI.
            $table->string('tingkat', 30)->default('ringan');

            $table->text('gejala')->nullable();
            $table->string('tindak_lanjut', 191)->nullable();
            $table->unsignedBigInteger('dilaporkan_oleh')->nullable();

            $table->timestamps();

            $table->index('jenis_vaksin', 'kipi_vaksin_idx');
            $table->index('tingkat', 'kipi_tingkat_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kipis');
        Schema::dropIfExists('kelahirans');
        Schema::dropIfExists('persalinans');
        Schema::dropIfExists('obstetri_pemeriksaans');
    }
};
