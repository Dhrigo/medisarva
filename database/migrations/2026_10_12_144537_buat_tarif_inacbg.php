<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Katalog tarif INA-CBG sesuai analisis node-55 (129.262 baris di SIMGOS).
 *
 * Setiap baris satu tarif untuk satu kombinasi kode CBG + kelas rawat +
 * regional. TARIFF_ORIGINAL adalah tarif Kemenkes; TARIFF adalah tarif efektif
 * setelah penyesuaian regional.
 *
 * Prasyarat: aturan migrasi iDRG 2025-05-01. Berisini harus dari berkas
 * resmi BPJS/Kemenkes, bukan pengarangan sistem.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inacbg_tarifs', function (Blueprint $table) {
            $table->id();

            $table->string('inacbg', 50)->index('inacbg_tarif_kode_idx');
            $table->string('regional', 10)->index('inacbg_tarif_regional_idx');
            $table->string('kode_tarif', 10)->nullable();

            $table->unsignedTinyInteger('kelas_rawat')->nullable();
            $table->unsignedTinyInteger('jenis_pelayanan')->nullable();

            $table->decimal('tarif_original', 14, 2)->nullable();
            $table->decimal('tarif', 14, 2);

            $table->timestamps();

            $table->unique(
                ['inacbg', 'regional', 'kelas_rawat', 'jenis_pelayanan'],
                'inacbg_tarif_unik'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inacbg_tarifs');
    }
};
