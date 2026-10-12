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
        Schema::table('set_bpjs', function (Blueprint $table) {
            $table->string('kedeputian_wilayah')->nullable()->after('USER_KEY');
            $table->string('kantor_cabang')->nullable()->after('kedeputian_wilayah');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('set_bpjs', function (Blueprint $table) {
            $table->dropColumn(['kedeputian_wilayah', 'kantor_cabang']);
        });
    }
};
