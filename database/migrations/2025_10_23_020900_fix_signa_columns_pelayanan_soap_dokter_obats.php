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
            // Drop kolom lama yang salah jika ada
            if (Schema::hasColumn('pelayanan_soap_dokter_obats', 'signa_frekuensi')) {
                $table->dropColumn('signa_frekuensi');
            }

            // Tambah kolom yang benar
            if (! Schema::hasColumn('pelayanan_soap_dokter_obats', 'signa_frekuensi_obat')) {
                $table->string('signa_frekuensi_obat')->nullable()->after('signa_deskriptif');
            }
            if (! Schema::hasColumn('pelayanan_soap_dokter_obats', 'signa_frekuensi_hari')) {
                $table->string('signa_frekuensi_hari')->nullable()->after('signa_frekuensi_obat');
            }
            if (! Schema::hasColumn('pelayanan_soap_dokter_obats', 'dtd_satuan')) {
                $table->string('dtd_satuan')->nullable()->after('dtd_mode');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pelayanan_soap_dokter_obats', function (Blueprint $table) {
            $table->dropColumn([
                'signa_frekuensi_obat',
                'signa_frekuensi_hari',
                'dtd_satuan',
            ]);
        });
    }
};
