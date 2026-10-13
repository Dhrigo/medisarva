<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Modul akuntansi: bagan akun (COA), jurnal umum, dan rinciannya.
 *
 * Jurnal umum memakai prinsip debit = kredit pada setiap penyimpanan,
 * sedangkan posting (penutupan) hanya boleh terjadi satu kali per jurnal
 * dan ditandai oleh kolom `diposting`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('akun_coas', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 12);
            $table->string('nama', 150);
            $table->string('jenis', 20);
            $table->decimal('saldo_awal', 14, 2)->default(0);
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->unique('kode', 'coa_kode_uq');
        });

        Schema::create('jurnal_umums', function (Blueprint $table) {
            $table->id();
            $table->string('nomor', 40);
            $table->date('tanggal');
            $table->string('keterangan', 200)->nullable();
            $table->decimal('total_debit', 14, 2)->default(0);
            $table->decimal('total_kredit', 14, 2)->default(0);
            $table->boolean('seimbang')->default(false);
            $table->boolean('diposting')->default(false);
            $table->timestamps();

            $table->unique('nomor', 'jurnal_nomor_uq');
        });

        Schema::create('jurnal_umum_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jurnal_id')->constrained('jurnal_umums')->cascadeOnDelete();
            $table->foreignId('coa_id')->constrained('akun_coas')->restrictOnDelete();
            $table->decimal('debit', 14, 2)->default(0);
            $table->decimal('kredit', 14, 2)->default(0);
            $table->timestamps();

            $table->index('jurnal_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jurnal_umum_details');
        Schema::dropIfExists('jurnal_umums');
        Schema::dropIfExists('akun_coas');
    }
};
