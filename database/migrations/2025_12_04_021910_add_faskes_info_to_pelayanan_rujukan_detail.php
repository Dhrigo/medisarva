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
        Schema::table('pelayanan_rujukan_detail', function (Blueprint $table) {
            // Check if columns don't exist before adding
            if (! Schema::hasColumn('pelayanan_rujukan_detail', 'nama_faskes')) {
                $table->string('nama_faskes')->nullable()->after('tujuan_rujukan_khusus');
            }
            if (! Schema::hasColumn('pelayanan_rujukan_detail', 'alamat_faskes')) {
                $table->text('alamat_faskes')->nullable()->after('nama_faskes');
            }
            if (! Schema::hasColumn('pelayanan_rujukan_detail', 'kelas')) {
                $table->string('kelas')->nullable()->after('alamat_faskes');
            }
            if (! Schema::hasColumn('pelayanan_rujukan_detail', 'kecamatan')) {
                $table->string('kecamatan')->nullable()->after('kelas');
            }
            if (! Schema::hasColumn('pelayanan_rujukan_detail', 'jarak')) {
                $table->string('jarak')->nullable()->after('kecamatan');
            }
            if (! Schema::hasColumn('pelayanan_rujukan_detail', 'jam_buka')) {
                $table->string('jam_buka')->nullable()->after('jarak');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pelayanan_rujukan_detail', function (Blueprint $table) {
            $table->dropColumn([
                'nama_faskes',
                'alamat_faskes',
                'kelas',
                'kecamatan',
                'jarak',
                'jam_buka',
            ]);
        });
    }
};
