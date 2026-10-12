<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Domain radiologi yang dinormalisasi.
 *
 * Tabel lama `radiologis` hanya menyimpan pasangan jenis dan pemeriksaan tanpa
 * order, pasien, prioritas, maupun status, sehingga hasil tidak dapat ditelusuri
 * ke permintaan dokter. Master jenis dan pemeriksaan tetap dipakai; yang dibangun
 * di sini adalah tata baru untuk order, item, dan bacaan hasil.
 *
 * Hasil radiologi bersifat deskriptif, bukan angka. Tidak ada rentang rujukan
 * maupun flag abnormal seperti pada laboratorium; penilaian mutlak berada pada
 * radiolog yang menuliskan temuan dan kesan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('radiologi_orders', function (Blueprint $table) {
            $table->id();

            // Episode asal permintaan, mis. 'pendaftaran'.
            $table->string('episode_type', 40);
            $table->unsignedBigInteger('episode_id')->nullable();

            $table->foreignId('pasien_id')->nullable()->constrained('pasiens')->nullOnDelete();
            $table->foreignId('pendaftaran_id')->nullable()->constrained('pendaftarans')->nullOnDelete();
            $table->foreignId('dokter_id')->nullable()->constrained('dokters')->nullOnDelete();

            // Modality permintaan, mis. 'CT' atau 'USG'. Bukan foreign key
            // karena nama modality berbeda antar instalasi dan bridging.
            $table->string('modality', 20)->nullable();

            // rutin | segera | darurat
            $table->string('prioritas', 20)->default('rutin');

            $table->dateTime('tanggal');
            $table->dateTime('target_baca')->nullable();

            // draf | diverifikasi | selesai_dibaca | dibatalkan
            $table->string('status', 30)->default('draf');

            // Hamil diperlukan karena menentukan boleh tidaknya pemaparan
            // radiasi. null berarti belum diketahui.
            $table->boolean('hamil')->nullable();
            $table->unsignedInteger('berat_badan_kg')->nullable();

            $table->text('catatan')->nullable();

            $table->unsignedBigInteger('dibuat_oleh')->nullable();
            $table->unsignedBigInteger('diverifikasi_oleh')->nullable();
            $table->dateTime('diverifikasi_pada')->nullable();

            $table->timestamps();

            $table->index(['episode_type', 'episode_id'], 'radiologi_orders_episode_idx');
            $table->index('status', 'radiologi_orders_status_idx');
            $table->index('prioritas', 'radiologi_orders_prioritas_idx');
        });

        Schema::create('radiologi_order_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('radiologi_order_id')
                ->constrained('radiologi_orders')
                ->cascadeOnDelete();

            // Rujukan ke master pemeriksaan lokal, boleh null bila pemeriksaan
            // belum terdaftar di master.
            $table->unsignedBigInteger('pemeriksaan_id')->nullable();
            $table->unsignedBigInteger('jenis_id')->nullable();

            $table->string('nama_pemeriksaan', 191);
            $table->string('ruang_id', 60)->nullable();

            $table->timestamps();

            $table->index('pemeriksaan_id', 'radiologi_items_pemeriksaan_idx');
        });

        Schema::create('radiologi_hasils', function (Blueprint $table) {
            $table->id();

            $table->foreignId('radiologi_order_id')
                ->constrained('radiologi_orders')
                ->cascadeOnDelete();

            $table->foreignId('radiologi_order_item_id')->nullable()
                ->constrained('radiologi_order_items')
                ->cascadeOnDelete();

            $table->text('temuan')->nullable();
            $table->text('kesan')->nullable();

            // Penunjuk apakah radiolog menilai temuan abnormal. Tidak dihitung
            // otomatis karena hasilnya teks bebas, bukan angka.
            $table->boolean('abnormal')->default(false);

            // Identifier studi DICOM untuk merujuk citra.
            $table->string('study_instance_uid', 100)->nullable();

            $table->unsignedBigInteger('dibaca_oleh')->nullable();
            $table->dateTime('dibaca_pada')->nullable();

            $table->timestamps();

            $table->index('radiologi_order_id', 'radiologi_hasils_order_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('radiologi_hasils');
        Schema::dropIfExists('radiologi_order_items');
        Schema::dropIfExists('radiologi_orders');
    }
};
