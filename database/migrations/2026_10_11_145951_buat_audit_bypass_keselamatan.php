<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jejak audit ketika petugas melewati aturan keselamatan obat.
 *
 * SIMGOS menyediakan bypass restriksi berdasarkan penjamin tanpa mencatat
 * siapa yang memutuskan. Apps Clinic tetap membuka opsi bypass untuk dua jenis restriksi,
 * tetapi setiap penggunaan wajib meninggalkan jejak yang dapat diaudit.
 *
 * Tabel ini sengaja tidak memakai foreign key ke episode karena episode pada
 * instalasi ini dapat berasal dari beberapa tabel episode. Rujukan disimpan
 * sebagai teks agar audit tetap utuh bila episode dihapus atau dimigrasikan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('apotek_audit_bypass', function (Blueprint $table) {
            $table->id();

            // Pengenal episode sesuai installment ini, mis. 'pendaftaran:123'.
            $table->string('episode_ref', 100);

            $table->string('kode_barang', 100);
            $table->string('nama_barang', 191);

            // Nilai enum PelanggaranKeselamatan.
            $table->string('jenis_pelanggaran', 60);

            // Ringkasan aturan yang dilanggar pada saat bypass diberikan.
            $table->json('rincian');

            // Alasan wajib. Tanpa alasan, bypass tidak sah.
            $table->text('alasan');

            $table->unsignedBigInteger('disetujui_oleh')->nullable();
            $table->timestamp('disetujui_pada')->nullable();

            $table->timestamps();

            $table->index('episode_ref', 'apotek_audit_bypass_episode_idx');
            $table->index('disetujui_oleh', 'apotek_audit_bypass_petugas_idx');
            $table->index('jenis_pelanggaran', 'apotek_audit_bypass_jenis_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('apotek_audit_bypass');
    }
};
