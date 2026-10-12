<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Penanda verifikasi klinis pada rentang rujukan.
 *
 * LOINC menjadi identitas global parameter lewat Satu Sehat, tetapi LOINC tidak
 * menerbitkan rentang rujukan; rentang bergantung pada metode alat dan populasi
 * setiap laboratorium. Karena itu angka yang dimasukkan dari pedoman perlu
 * ditandai mana yang sudah ditelaah kepala laboratorium.
 *
 * Rentang yang belum terverifikasi tidak dipakai menilai hasil. Tanpa penanda
 * ini, data seed bisa diam-diam menentukan keputusan klinis.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lab_rentang_rujukans', function (Blueprint $table): void {
            $table->boolean('terverifikasi')->default(false)->after('aktif');
            $table->unsignedBigInteger('terverifikasi_oleh')->nullable()->after('terverifikasi');
            $table->dateTime('terverifikasi_pada')->nullable()->after('terverifikasi_oleh');

            $table->index('terverifikasi', 'lab_rentang_rujukan_verif_idx');
        });
    }

    public function down(): void
    {
        Schema::table('lab_rentang_rujukans', function (Blueprint $table): void {
            $table->dropIndex('lab_rentang_rujukan_verif_idx');
            $table->dropColumn(['terverifikasi', 'terverifikasi_oleh', 'terverifikasi_pada']);
        });
    }
};
