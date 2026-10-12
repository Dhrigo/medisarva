<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kolom kode_http sempit.
 *
 * unsignedTinyInteger maksimal 255, tetapi log bridging bisa memuat kode
 * HTTP 500, 502, dan seterusnya. Kode dipipihkan ke unsigned small integer.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bridging_logs', function (Blueprint $table): void {
            $table->unsignedSmallInteger('kode_http')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('bridging_logs', function (Blueprint $table): void {
            $table->unsignedTinyInteger('kode_http')->nullable()->change();
        });
    }
};
