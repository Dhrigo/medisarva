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
        Schema::table('pelayanan_soap_bidan_obats', function (Blueprint $table) {
            // Columns from add_racikan...
            if (! Schema::hasColumn('pelayanan_soap_bidan_obats', 'racikan_id')) {
                $table->integer('racikan_id')->nullable()->after('penanda');
            }
            if (! Schema::hasColumn('pelayanan_soap_bidan_obats', 'nama_racikan')) {
                $table->string('nama_racikan', 255)->nullable()->after('racikan_id');
            }

            // Columns from create table updates (if not present)
            if (! Schema::hasColumn('pelayanan_soap_bidan_obats', 'jumlah_diberikan')) {
                $table->string('jumlah_diberikan', 255)->nullable()->after('nama_obat');
            }
            if (! Schema::hasColumn('pelayanan_soap_bidan_obats', 'satuan_signa')) {
                $table->string('satuan_signa', 255)->nullable()->after('satuan_gudang');
            }
            if (! Schema::hasColumn('pelayanan_soap_bidan_obats', 'dtd')) {
                $table->string('dtd', 255)->nullable()->after('penggunaan');
            }
            if (! Schema::hasColumn('pelayanan_soap_bidan_obats', 'dtd_mode')) {
                $table->string('dtd_mode', 255)->nullable()->after('dtd');
            }
            if (! Schema::hasColumn('pelayanan_soap_bidan_obats', 'dtd_satuan')) {
                $table->string('dtd_satuan')->nullable()->after('dtd_mode');
            }

            // Columns from add_signa_deskriptif... and fix_signa...
            if (! Schema::hasColumn('pelayanan_soap_bidan_obats', 'signa_deskriptif')) {
                $table->text('signa_deskriptif')->nullable()->after('signa');
            }
            if (! Schema::hasColumn('pelayanan_soap_bidan_obats', 'signa_frekuensi_obat')) {
                $table->string('signa_frekuensi_obat')->nullable()->after('signa_deskriptif');
            }
            if (! Schema::hasColumn('pelayanan_soap_bidan_obats', 'signa_frekuensi_hari')) {
                $table->string('signa_frekuensi_hari')->nullable()->after('signa_frekuensi_obat');
            }
            if (! Schema::hasColumn('pelayanan_soap_bidan_obats', 'signa_dosis')) {
                $table->string('signa_dosis')->nullable()->after('signa_frekuensi_hari');
            }
            if (! Schema::hasColumn('pelayanan_soap_bidan_obats', 'signa_durasi')) {
                $table->string('signa_durasi')->nullable()->after('signa_dosis');
            }
            if (! Schema::hasColumn('pelayanan_soap_bidan_obats', 'signa_durasi_satuan')) {
                $table->string('signa_durasi_satuan')->nullable()->after('signa_durasi');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pelayanan_soap_bidan_obats', function (Blueprint $table) {
            $table->dropColumn([
                'racikan_id',
                'nama_racikan',
                'jumlah_diberikan',
                'satuan_signa',
                'dtd',
                'dtd_mode',
                'dtd_satuan',
                'signa_deskriptif',
                'signa_frekuensi_obat',
                'signa_frekuensi_hari',
                'signa_dosis',
                'signa_durasi',
                'signa_durasi_satuan',
            ]);
        });
    }
};
