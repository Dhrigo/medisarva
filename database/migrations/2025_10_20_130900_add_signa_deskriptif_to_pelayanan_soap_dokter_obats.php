<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('pelayanan_soap_dokter_obats', function (Blueprint $table) {
            // Tambah kolom untuk signa deskriptif
            $table->text('signa_deskriptif')->nullable()->after('signa');
            $table->string('signa_frekuensi')->nullable()->after('signa_deskriptif');
            $table->string('signa_dosis')->nullable()->after('signa_frekuensi');
            $table->string('signa_durasi')->nullable()->after('signa_dosis');
            $table->string('signa_durasi_satuan')->nullable()->after('signa_durasi');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pelayanan_soap_dokter_obats', function (Blueprint $table) {
            $table->dropColumn([
                'signa_deskriptif',
                'signa_frekuensi',
                'signa_dosis',
                'signa_durasi',
                'signa_durasi_satuan',
            ]);
        });
    }
};
