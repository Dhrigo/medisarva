<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pusat domain gudang yang di normalisasi.
 *
 * SIMGOS menyimpan stok pada tabel master dan per ruang tanpa jejaking; Apps
 * Klinik memisahkannya: master barang tanpa kolom stok, stok tersimpan pada
 * satu tabel dengan batch, mutasi dicatat pada ledger immutable.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gudang_barangs', function (Blueprint $table) {
            $table->id();

            $table->string('kode', 30)->unique('gudang_barang_kode_uq');
            $table->string('nama', 191);

            // kategori biasa: '7' obat, '1' alkes, '2' bmhp, misal.
            $table->string('kategori', 20)->nullable();
            $table->string('satuan', 20)->nullable();
            $table->unsignedTinyInteger('formularium')->nullable();
            $table->boolean('klaim_terpisah')->default(false);
            $table->string('jenis_penggunaan', 30)->nullable();

            // Harga riwayat sebaiknya di tabel harga terpisah; ini hanya harga
            // baca terkini untuk tampilan, bukan hukum akuntansi.
            $table->decimal('harga_beli_terkini', 12, 2)->nullable();

            $table->boolean('aktif')->default(true);

            $table->timestamps();

            $table->index('kategori', 'gudang_barang_kategori_idx');
        });

        Schema::create('gudang_stoks', function (Blueprint $table) {
            $table->id();

            $table->foreignId('gudang_barang_id')
                ->constrained('gudang_barangs')
                ->cascadeOnDelete();

            $table->string('ruang', 60)->nullable();
            $table->string('batch', 50)->nullable();
            $table->date('masa_berlaku')->nullable();

            $table->decimal('stok', 14, 2)->default(0);
            $table->unsignedBigInteger('terverifikasi_oleh')->nullable();

            $table->timestamps();

            $table->index(['gudang_barang_id', 'ruang'], 'gudang_stok_barang_ruang_idx');
            $table->index('masa_berlaku', 'gudang_stok_berlaku_idx');
        });

        Schema::create('gudang_mutasi_stoks', function (Blueprint $table) {
            $table->id();

            $table->foreignId('gudang_stok_id')
                ->constrained('gudang_stoks')
                ->cascadeOnDelete();

            $table->foreignId('gudang_barang_id')
                ->constrained('gudang_barangs')
                ->cascadeOnDelete();

            // masuk | keluar | penyesuaian
            $table->string('tipe', 20);

            $table->decimal('qty', 14, 2);
            $table->decimal('qty_sebelum', 14, 2);
            $table->decimal('qty_sesudah', 14, 2);

            // Rujukan: 'pemakaian_bhp:9' atau 'stok_opname:3'.
            $table->string('referensi_tipe', 50)->nullable();
            $table->unsignedBigInteger('referensi_id')->nullable();

            $table->text('catatan')->nullable();
            $table->unsignedBigInteger('user_input')->nullable();
            $table->unsignedBigInteger('dibalik_oleh')->nullable();

            $table->timestamps();

            // Mutasi menunjuk stok (yang sudah punya ruang), bukan tanpa kolom
            // `ruang` sendiri, agar pencarian tetap melalui stok yang berlaku.
            $table->index('gudang_barang_id', 'gudang_mutasi_barang_idx');
        });

        Schema::create('gudang_stok_opnames', function (Blueprint $table) {
            $table->id();

            $table->string('ruang', 60);
            $table->date('tanggal');

            // batal | proses | final — tiru enum SIMGOS
            $table->string('status', 20)->default('proses');

            $table->text('catatan')->nullable();
            $table->unsignedBigInteger('oleh')->nullable();
            $table->unsignedBigInteger('final_oleh')->nullable();
            $table->dateTime('final_pada')->nullable();

            $table->timestamps();

            $table->index(['ruang', 'tanggal'], 'gudang_opname_ruang_tanggal_idx');
        });

        Schema::create('gudang_keluars', function (Blueprint $table) {
            $table->id();

            $table->string('no_pemakaian', 30)->nullable()->unique('gudang_keluar_no_uq');

            // Kunjungan yang memakai barang, diambil lewat BHP.
            $table->foreignId('pendaftaran_id')->nullable()
                ->constrained('pendaftarans')->nullOnDelete();

            $table->text('keterangan')->nullable();
            $table->unsignedBigInteger('user_input')->nullable();
            $table->unsignedBigInteger('dibalik_oleh')->nullable();

            $table->timestamps();

            $table->index('pendaftaran_id', 'gudang_keluar_pendaftaran_idx');
        });

        Schema::create('gudang_keluar_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('gudang_keluar_id')->constrained('gudang_keluars')->cascadeOnDelete();
            $table->foreignId('gudang_barang_id')->constrained('gudang_barangs')->cascadeOnDelete();

            $table->decimal('qty', 14, 2);

            $table->timestamps();

            $table->index('gudang_barang_id', 'gudang_keluar_item_barang_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gudang_keluar_items');
        Schema::dropIfExists('gudang_keluars');
        Schema::dropIfExists('gudang_stok_opnames');
        Schema::dropIfExists('gudang_mutasi_stoks');
        Schema::dropIfExists('gudang_stoks');
        Schema::dropIfExists('gudang_barangs');
    }
};
