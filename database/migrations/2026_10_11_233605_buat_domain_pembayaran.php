<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Domain pembayaran.
 *
 * Meniru bentuk SIMGOS: satu tagihan dapat menaungi beberapa pendaftaran lewat
 * tabel penghubung, dan tagihan memiliki kolom kunci agar tidak bisa diubah
 * setelah dibayar.
 *
 * Diperbaiki dari SIMGOS: 18 kolom kategori besar dipisah ke tabel komponen
 * sehingga kategori baru tidak lagi jatuh ke KEPERAWATAN sebagai sisa.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pembayaran_tagihans', function (Blueprint $table) {
            $table->id();

            // Pengenal tagihan pola SIMGOS: tanggal + urut.
            $table->string('nomor', 20)->unique('pembayaran_tagihan_nomor_uq');

            $table->dateTime('tanggal');

            // 1 = biasa; gabungan dan pemisahan menimpa jenis.
            $table->unsignedTinyInteger('jenis')->default(1);

            $table->decimal('pembulatan', 12, 2)->default(0);
            $table->decimal('total', 14, 2)->default(0);

            // KUNCI: setelah dikunci rincian tidak boleh berubah.
            $table->boolean('terkunci')->default(false);
            $table->unsignedBigInteger('dikunci_oleh')->nullable();
            $table->dateTime('dikunci_pada')->nullable();

            $table->timestamps();
        });

        Schema::create('pembayaran_tagihan_pendaftarans', function (Blueprint $table) {
            $table->id();

            $table->foreignId('pembayaran_tagihan_id')
                ->constrained('pembayaran_tagihans')
                ->cascadeOnDelete();

            $table->foreignId('pendaftaran_id')
                ->constrained('pendaftarans')
                ->cascadeOnDelete();

            $table->unique(
                ['pembayaran_tagihan_id', 'pendaftaran_id'],
                'pembayaran_tagihan_pendaftaran_uq',
            );
        });

        Schema::create('pembayaran_tagihan_komponens', function (Blueprint $table) {
            $table->id();

            $table->foreignId('pembayaran_tagihan_id')
                ->constrained('pembayaran_tagihans')
                ->cascadeOnDelete();

            // Kategori pendanaan JKN: prosedur_non_bedah, prosedur_bedah,
            // konsultasi, tenaga_ahli, keperawatan, penunjang, radiologi,
            // laboratorium, bank_darah, rehab_medik, akomodasi,
            // akomodasi_intensif, obat, alkes, bmhp, sewa_alat.
            $table->string('kategori', 40);

            $table->decimal('total', 14, 2)->default(0);

            $table->unique(['pembayaran_tagihan_id', 'kategori'], 'pembayaran_komponen_uq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran_tagihan_komponens');
        Schema::dropIfExists('pembayaran_tagihan_pendaftarans');
        Schema::dropIfExists('pembayaran_tagihans');
    }
};
