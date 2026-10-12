<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Etalase naik kelas dan topup pada grouping INA-CBG.
 *
 * SP `prosesPerhitunganBPJSMode1` membedakan kelas hak pasien dari kelas
 * naik, biaya topup dipisah. Apps Klinik menyimpan ketiganya secara sinar
 * agar hasil grouping dapat diaudit ulang.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inacbg_groupings', function (Blueprint $table) {
            $table->unsignedTinyInteger('kelas_hak')->nullable()->after('kelas_rawat');
            $table->decimal('tarif_hak', 14, 2)->nullable()->after('tarif_inacbg');
            $table->decimal('topup', 14, 2)->default(0)->after('sisa_pasien');
        });
    }

    public function down(): void
    {
        Schema::table('inacbg_groupings', function (Blueprint $table) {
            $table->dropColumn(['kelas_hak', 'tarif_hak', 'topup']);
        });
    }
};
