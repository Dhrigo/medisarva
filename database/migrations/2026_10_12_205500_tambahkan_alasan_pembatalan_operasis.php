<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Alasan pembatalan operasi berkolom sendiri.
 *
 * Pemumpulan menyimpan alasan batal ke kolom `komplikasi`; ini pencampuran
 * semantik data yang merusak laporan komplikasi bedah. Apps Klinik memisahkannya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('operasis', function (Blueprint $table) {
            $table->text('alasan_pembatalan')->nullable()->after('laporan_operasi');
        });
    }

    public function down(): void
    {
        Schema::table('operasis', function (Blueprint $table) {
            $table->dropColumn('alasan_pembatalan');
        });
    }
};
