<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Domain resep yang dinormalisasi untuk apotek.
 *
 * Tabel lama `pelayanan_soap_dokter_obats` tidak dapat dipakai gerbang
 * keselamatan karena tidak menyimpan `kode_barang` (hanya `nama_obat` berupa
 * teks), tidak punya `ruang_id`, `jumlah_diberikan` bertipe varchar, dan tidak
 * mencatat asal resep. Empat hal itu justru prasyarat seluruh aturan
 * keselamatan, sehingga domain ini dibuat terpisah.
 *
 * Data identitas pasien tidak didenormalisasi ke tiap baris seperti pada
 * tabel lama. Satu resep berua pada satu episode yang dirujuk lewat
 * `episode_type` dan `episode_id`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('apotek_reseps', function (Blueprint $table) {
            $table->id();

            // Episode asal resep, mis. 'pendaftaran' atau 'kunjungan'.
            $table->string('episode_type', 40);

            $table->unsignedBigInteger('episode_id')->nullable();

            $table->foreignId('pasien_id')->nullable()->constrained('pasiens')->nullOnDelete();
            $table->foreignId('pendaftaran_id')->nullable()->constrained('pendaftarans')->nullOnDelete();
            $table->foreignId('dokter_id')->nullable()->constrained('dokters')->nullOnDelete();

            $table->dateTime('tanggal');

            // Tingkat formularium: 1, 2, atau 3.
            $table->unsignedTinyInteger('formularium')->default(3);

            // draf | diverifikasi | dibatalkan
            $table->string('status', 30)->default('draf');

            $table->unsignedBigInteger('dibuat_oleh')->nullable();
            $table->unsignedBigInteger('diverifikasi_oleh')->nullable();
            $table->dateTime('diverifikasi_pada')->nullable();

            $table->timestamps();

            $table->index(['episode_type', 'episode_id'], 'apotek_reseps_episode_idx');
            $table->index('status', 'apotek_reseps_status_idx');
        });

        Schema::create('apotek_resep_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('apotek_resep_id')
                ->constrained('apotek_reseps')
                ->cascadeOnDelete();

            // Kode barang dari master barang instalasi ini. Wajib karena seluruh
            // aturan keselamatan memetakan lewat kode, bukan nama.
            $table->string('kode_barang', 100);

            $table->string('nama_barang', 191);

            // Numerik, bukan varchar seperti pada tabel lama, karena jumlah
            // dibandingkan dengan sisa layanan dan stok.
            $table->decimal('qty', 12, 4);

            $table->string('satuan', 30)->nullable();

            // Ruang pelayanan. Tidak ada tabel ruang di instalasi ini, jadi
            // disimpan sebagai angka tanpa foreign key.
            $table->unsignedInteger('ruang_id')->nullable();

            // Asal resep, mis. 'P', 'I', 'AP1'.
            $table->string('asal_resep', 20)->nullable();

            // Sisa layanan yang boleh dipotong. null berarti tanpa pembatas.
            $table->decimal('sisa_layanan_qty', 12, 4)->nullable();

            $table->text('instruksi')->nullable();
            $table->string('signa', 191)->nullable();

            $table->timestamps();

            $table->index('kode_barang', 'apotek_resep_items_barang_idx');
            $table->index('ruang_id', 'apotek_resep_items_ruang_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('apotek_resep_items');
        Schema::dropIfExists('apotek_reseps');
    }
};
