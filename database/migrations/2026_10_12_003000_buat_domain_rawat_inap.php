<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Domain rawat inap.
 *
 * Tiga tingkat entitas SIMGOS dipertahankan: ruangan - kamar - tempat tidur,
 * dan pemisahan rencana klinis (indikasi) dari permintaan tempat tidur (kelas,
 * prioritas). Modul ini hanya aktif untuk instalasi rumah_sakit.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rawat_inap_ruangans', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique('rawat_inap_ruangan_kode_uq');
            $table->string('nama', 191);

            // Intensive | High Dependency | Intermediate | Reguler | Isolation |
            // Nursery | NICU | PICU
            $table->string('jenis_ruang', 30);

            $table->unsignedTinyInteger('kelas')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->index('jenis_ruang', 'rawat_inap_ruangan_jenis_idx');
        });

        Schema::create('rawat_inap_kamars', function (Blueprint $table) {
            $table->id();

            $table->foreignId('rawat_inap_ruangan_id')
                ->constrained('rawat_inap_ruangans', 'id', 'rinap_kamar_ruangan_fk')
                ->cascadeOnDelete();

            $table->string('nama_kamar', 50);
            $table->unsignedTinyInteger('kelas');

            $table->timestamps();

            $table->index(['rawat_inap_ruangan_id', 'kelas'], 'rawat_inap_kamar_ruangan_kelas_idx');
        });

        Schema::create('rawat_inap_tempat_tidurs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('rawat_inap_kamar_id')
                ->constrained('rawat_inap_kamars', 'id', 'rinap_tidur_kamar_fk')
                ->cascadeOnDelete();

            $table->string('nama_tempat_tidur', 30);

            // kosong | terisi | perbaikan
            $table->string('status', 20)->default('kosong');

            $table->decimal('tarif_harian', 12, 2)->nullable();
            $table->timestamps();

            $table->index('status', 'rawat_inap_tempat_tidur_status_idx');
        });

        Schema::create('rawat_inap_rencanas', function (Blueprint $table) {
            $table->id();

            $table->foreignId('pendaftaran_id')->constrained('pendaftarans', 'id', 'rinap_rencana_pendaftaran_fk')->cascadeOnDelete();
            $table->foreignId('pasien_id')->nullable()->constrained('pasiens', 'id', 'rinap_rencana_pasien_fk')->nullOnDelete();
            $table->foreignId('dokter_id')->nullable()->constrained('dokters', 'id', 'rinap_rencana_dokter_fk')->nullOnDelete();

            $table->string('jenis_ruang', 30)->nullable();
            $table->date('tanggal');
            $table->text('indikasi');

            $table->string('status', 20)->default('proses');
            $table->unsignedBigInteger('dibuat_oleh')->nullable();

            $table->timestamps();
        });

        Schema::create('rawat_inap_permintaan_tempat_tidurs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('rawat_inap_rencana_id')->nullable()
                ->constrained('rawat_inap_rencanas', 'id', 'rinap_permintaan_rencana_fk')->nullOnDelete();

            $table->foreignId('pasien_id')->nullable()->constrained('pasiens', 'id', 'rinap_permintaan_pasien_fk')->nullOnDelete();

            $table->unsignedTinyInteger('kelas_direncanakan')->nullable();
            $table->unsignedTinyInteger('kelas_alternatif')->nullable();
            $table->unsignedTinyInteger('prioritas')->default(1);

            // kosong | dipenuhi | batal
            $table->string('status', 20)->default('kosong');

            $table->foreignId('tempat_tidur_id')->nullable()
                ->constrained('rawat_inap_tempat_tidurs', 'id', 'rinap_permintaan_tidur_fk')->nullOnDelete();

            $table->unsignedBigInteger('pemohon')->nullable();
            $table->timestamps();

            $table->index(['status', 'prioritas'], 'rawat_inap_permintaan_status_prioritas_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rawat_inap_permintaan_tempat_tidurs');
        Schema::dropIfExists('rawat_inap_rencanas');
        Schema::dropIfExists('rawat_inap_tempat_tidurs');
        Schema::dropIfExists('rawat_inap_kamars');
        Schema::dropIfExists('rawat_inap_ruangans');
    }
};
