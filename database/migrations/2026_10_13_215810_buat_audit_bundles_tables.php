<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Modul Audit Bundle Keselamatan Pasien (Kemenkes 12 paket residu Khanza).
 *
 * Tiga tabel generik: definisi paket, butir pertanyaan, dan hasil audit yang
 * menyimpan jawaban sebagai JSON agar butir bisa bertambah tanpa migrasi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_bundles', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 150);
            $table->string('kode', 40)->unique('audit_bundles_kode_uq');
            $table->text('deskripsi')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('audit_bundle_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('audit_bundle_id')->constrained('audit_bundles')->cascadeOnDelete();
            $table->text('pertanyaan');
            $table->unsignedTinyInteger('urutan')->default(0);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
            $table->index([
                'audit_bundle_id',
            ], 'audit_bundle_items_bundle_idx');
        });

        Schema::create('audit_bundle_hasils', function (Blueprint $table) {
            $table->id();
            $table->foreignId('audit_bundle_id')->constrained('audit_bundles')->cascadeOnDelete();
            $table->date('tanggal');
            $table->string('lokasi', 120)->nullable(); // bangsal/poli/unit
            $table->string('nomor_register', 60)->nullable(); // bila ber-tautan pasien
            $table->json('jawaban'); // [['item_id'=>, 'ya'=>bool, 'tidak_aplikabel'=>bool]]
            $table->unsignedTinyInteger('skor_persen');
            $table->text('catatan')->nullable();
            $table->unsignedBigInteger('petugas_id')->nullable();
            $table->timestamps();
            $table->index(['audit_bundle_id', 'tanggal'], 'audit_bundle_hasil_pangkal_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_bundle_hasils');
        Schema::dropIfExists('audit_bundle_items');
        Schema::dropIfExists('audit_bundles');
    }
};
