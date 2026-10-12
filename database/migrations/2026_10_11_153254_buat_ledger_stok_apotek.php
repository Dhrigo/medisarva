<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ledger pergerakan stok apotek.
 *
 * Tabel lama `stok_apoteks` hanya menyimpan qty terkini sebagai varchar, sehingga
 * perubahan stok tidak dapat ditelusuri dan pembulatan teks dapat merusak
 * angka. Ledger ini menyimpan setiap perubahan sebagai baris yang tidak pernah
 * diubah, sehingga jumlah saat ini selalu dapat dihitung ulang dan selisih
 * dapat ditelusuri.
 *
 * Setiap baris menyimpan nilai sebelum dan sesudah agar pemeriksaan internal
 * tidak perlu membaca agregat yang bisa tidak sinkron.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('apotek_stok_mutasi', function (Blueprint $table) {
            $table->id();

            $table->string('kode_obat', 100);

            // Batch obat pada instalasi ini. Null berarti obat tanpa batch.
            $table->string('batch', 100)->nullable();
            $table->string('expired', 30)->nullable();

            // masuk | keluar | penyesuaian
            $table->string('tipe', 20);

            // Selalu positif. Arah perubahan ditentukan oleh `tipe`.
            $table->decimal('qty', 12, 4);

            $table->string('satuan', 30)->nullable();

            // Saldo sebelum dan sesudah perubahan.
            $table->decimal('qty_sebelum', 12, 4);
            $table->decimal('qty_sesudah', 12, 4);

            // Rujukan asal, mis. 'apotek_resep:12' atau 'penyesuaian:99'.
            $table->string('referensi_tipe', 50)->nullable();
            $table->unsignedBigInteger('referensi_id')->nullable();
            $table->string('referensi_ref', 100)->nullable();

            $table->text('catatan')->nullable();

            $table->unsignedBigInteger('user_input')->nullable();
            $table->timestamps();

            $table->index(['kode_obat', 'created_at'], 'apotek_stok_mutasi_barang_idx');
            $table->index(['referensi_tipe', 'referensi_id'], 'apotek_stok_mutasi_ref_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('apotek_stok_mutasi');
    }
};
