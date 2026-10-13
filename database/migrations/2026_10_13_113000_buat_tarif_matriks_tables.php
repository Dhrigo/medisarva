<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Matriks tarif rumah tangga: tindakan, administrasi, ruang, oksigen, farmasi.
 *
 * Setiap tabel memakai kunci unik sesuai kombinasi tarifnya supaya penyimpanan
 * idempoten (updateOrCreate tidak menduplikasi baris). Kolom nomor_sk dan
 * tanggal_sk menjadi dasar kepatuhan harga reguler (temuan analisis #16):
 * tarif tanpa dasar SK tidak dapat dipertanggungjawabkan saat audit.
 *
 * Kepatuhan nilai tarif (> 0) dijaga pada validator layanan, bukan konstrain DB.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('master_tarif_tindakans', function (Blueprint $table) {
            $table->id();

            $table->foreignId('tindakan_id')
                ->constrained('tindakans')
                ->cascadeOnDelete();

            // 1 = kelas 1, 2 = kelas 2, 3 = kelas 3; null berlaku untuk semua kelas.
            $table->unsignedTinyInteger('kelas_rawat')->nullable();

            $table->foreignId('penjamin_id')
                ->nullable()
                ->constrained('penjamins')
                ->nullOnDelete();

            $table->decimal('tarif', 14, 2);

            $table->string('nomor_sk', 100)->nullable();
            $table->date('tanggal_sk')->nullable();

            $table->timestamps();

            $table->unique(
                ['tindakan_id', 'kelas_rawat', 'penjamin_id'],
                'tarif_tindakan_uq',
            );
        });

        Schema::create('master_tarif_administrasis', function (Blueprint $table) {
            $table->id();

            $table->string('kategori', 60);
            $table->decimal('tarif', 14, 2);

            $table->string('nomor_sk', 100)->nullable();
            $table->date('tanggal_sk')->nullable();

            $table->timestamps();

            $table->unique(['kategori'], 'tarif_administrasi_uq');
        });

        Schema::create('master_tarif_ruangs', function (Blueprint $table) {
            $table->id();

            $table->string('ruangan', 60);

            // 1 = kelas 1, 2 = kelas 2, 3 = kelas 3; null berlaku untuk semua kelas.
            $table->unsignedTinyInteger('kelas_rawat')->nullable();

            $table->decimal('tarif_hari', 14, 2);

            $table->string('nomor_sk', 100)->nullable();
            $table->date('tanggal_sk')->nullable();

            $table->timestamps();

            $table->unique(
                ['ruangan', 'kelas_rawat'],
                'tarif_ruangan_uq',
            );
        });

        Schema::create('master_tarif_o2s', function (Blueprint $table) {
            $table->id();

            // nasal_kateter, mask_dewasa, mask_anak, t_tengah, niva.
            $table->string('jenis', 40);

            $table->decimal('tarif_per_jam', 14, 2);
            $table->decimal('tarif_per_hari', 14, 2)->nullable();

            $table->string('nomor_sk', 100)->nullable();
            $table->date('tanggal_sk')->nullable();

            $table->timestamps();

            $table->unique(['jenis'], 'tarif_o2_uq');
        });

        Schema::create('master_tarif_farmasi_kelass', function (Blueprint $table) {
            $table->id();

            $table->foreignId('penjamin_id')
                ->constrained('penjamins')
                ->cascadeOnDelete();

            $table->decimal('margin_percent', 7, 2);

            $table->string('nomor_sk', 100)->nullable();
            $table->date('tanggal_sk')->nullable();

            $table->timestamps();

            $table->unique(['penjamin_id'], 'tarif_farmasi_uq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('master_tarif_farmasi_kelass');
        Schema::dropIfExists('master_tarif_o2s');
        Schema::dropIfExists('master_tarif_ruangs');
        Schema::dropIfExists('master_tarif_administrasis');
        Schema::dropIfExists('master_tarif_tindakans');
    }
};
