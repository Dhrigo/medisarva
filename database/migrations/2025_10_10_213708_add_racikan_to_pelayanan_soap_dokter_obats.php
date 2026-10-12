<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pelayanan_soap_dokter_obats', function (Blueprint $table) {
            $table->integer('racikan_id')->nullable()->after('penanda');
            $table->string('nama_racikan', 255)->nullable()->after('racikan_id');
        });
    }

    public function down(): void
    {
        Schema::table('pelayanan_soap_dokter_obats', function (Blueprint $table) {
            if (Schema::hasColumn('pelayanan_soap_dokter_obats', 'nama_racikan')) {
                $table->dropColumn('nama_racikan');
            }
            if (Schema::hasColumn('pelayanan_soap_dokter_obats', 'racikan_id')) {
                $table->dropColumn('racikan_id');
            }
        });
    }
};
