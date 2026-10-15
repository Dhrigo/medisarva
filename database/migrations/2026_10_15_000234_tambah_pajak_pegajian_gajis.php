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
        Schema::table('pegajian_gajis', function (Blueprint $table) {
            $table->string('status_ptkp', 8)->default('TK/0')->after('tunjangan');
            $table->boolean('npwp')->default(true)->after('status_ptkp');
            $table->float('iuran_pensiun')->default(0)->after('npwp');
            $table->float('bruto')->default(0)->after('iuran_pensiun');
            $table->float('pph21')->default(0)->after('bruto');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pegajian_gajis', function (Blueprint $table) {
            $table->dropColumn(['status_ptkp', 'npwp', 'iuran_pensiun', 'bruto', 'pph21']);
        });
    }
};
