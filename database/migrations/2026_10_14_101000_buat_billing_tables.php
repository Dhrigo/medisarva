<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Gabungan billing rawat inap: akomodasi + visite + tindakan + obat.
 *
 * Memakai ulang tabel pembayaran_tagihans yang sudah ada lewat kolom
 * tagihan_id; tidak membuat tabel tagihan baru.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('billing_gabungans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('pendaftaran_id')->index();
            $table->unsignedBigInteger('pasien_id')->nullable()->index();
            $table->date('tanggal_masuk');
            $table->date('tanggal_keluar')->nullable();
            $table->string('nama_ruang', 100)->nullable();
            $table->string('kelas', 10)->nullable();
            $table->decimal('total_akomodasi', 14, 2)->default(0);
            $table->decimal('total_visite', 14, 2)->default(0);
            $table->decimal('total_tindakan', 14, 2)->default(0);
            $table->decimal('total_obat', 14, 2)->default(0);
            $table->decimal('total', 14, 2)->default(0);
            $table->string('status', 20)->default('draf');
            $table->unsignedBigInteger('tagihan_id')->nullable();
            $table->unsignedBigInteger('dibuat_oleh')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_gabungans');
    }
};
