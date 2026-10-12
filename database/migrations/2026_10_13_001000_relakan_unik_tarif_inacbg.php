<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Katalog resmi INA-CBG memuat kombinasi ganda (kode AP vs BP pada
 * kombinasi sama) persis seperti `inacbg.tarif_inacbg` SIMGOS yang
 * hanya memakai indeks biasa. Kunci unik Apps Klinik dilepas ke indeks
 * agar impor melengkapi data resmi apa adanya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inacbg_tarifs', function (Blueprint $table) {
            $table->dropUnique('inacbg_tarif_unik');
            $table->index(['inacbg', 'regional', 'kelas_rawat', 'jenis_pelayanan'], 'inacbg_tarif_cari_idx');
        });
    }

    public function down(): void
    {
        Schema::table('inacbg_tarifs', function (Blueprint $table) {
            $table->dropIndex('inacbg_tarif_cari_idx');
            $table->unique(['inacbg', 'regional', 'kelas_rawat', 'jenis_pelayanan'], 'inacbg_tarif_unik');
        });
    }
};
