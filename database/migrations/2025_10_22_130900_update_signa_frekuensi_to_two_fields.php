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
            // Add new columns for split frequency fields
            $table->string('signa_frekuensi_obat')->nullable()->after('signa_deskriptif');
            $table->string('signa_frekuensi_hari')->default('1')->after('signa_frekuensi_obat');

            // Drop old column
            $table->dropColumn('signa_frekuensi');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pelayanan_soap_dokter_obats', function (Blueprint $table) {
            // Restore old column
            $table->string('signa_frekuensi')->nullable()->after('signa_deskriptif');

            // Drop new columns
            $table->dropColumn(['signa_frekuensi_obat', 'signa_frekuensi_hari']);
        });
    }
};
