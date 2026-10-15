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
            $table->string('metode_pph', 10)->default('ter')->after('pph21');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pegajian_gajis', function (Blueprint $table) {
            $table->dropColumn('metode_pph');
        });
    }
};
