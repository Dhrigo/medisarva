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
            // Add additional faskes information fields
            if (! Schema::hasColumn('pelayanan_rujukan_detail', 'telepon_faskes')) {
                $table->string('telepon_faskes')->nullable()->after('alamat_faskes');
            }
            if (! Schema::hasColumn('pelayanan_rujukan_detail', 'kapasitas')) {
                $table->string('kapasitas')->nullable()->after('jam_buka');
            }
            if (! Schema::hasColumn('pelayanan_rujukan_detail', 'jumlah_rujukan')) {
                $table->string('jumlah_rujukan')->nullable()->after('kapasitas');
            }
            if (! Schema::hasColumn('pelayanan_rujukan_detail', 'persentase_kapasitas')) {
                $table->string('persentase_kapasitas')->nullable()->after('jumlah_rujukan');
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
                'telepon_faskes',
                'kapasitas',
                'jumlah_rujukan',
                'persentase_kapasitas',
            ]);
        });
    }
};
