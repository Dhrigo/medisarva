<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jejak bridging (audit) dan konfigurasi klien Satu Sehat.
 *
 * SIMGOS membiarkan writeLog default false sehingga klaim berangkat tanpa
 * jejak. Apps Klinik menegakkan kebalikannya: setiappermintaan yang keluar ke
 * eksternal wajib tercatat.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bridging_logs', function (Blueprint $table) {
            $table->id();

            // bpjs | idrg | satusehat | lis
            $table->string('sistem', 20)->index('bridging_logs_sistem_idx');

            $table->string('endpoint', 191)->nullable();
            $table->string('metode', 10)->default('POST');

            $table->json('headers')->nullable();
            $table->json('request')->nullable();
            $table->json('response')->nullable();

            $table->unsignedTinyInteger('kode_http')->nullable();
            $table->unsignedBigInteger('durasi_ms')->nullable();
            $table->string('ip_asal', 60)->nullable();

            $table->unsignedBigInteger('user_input')->nullable();

            $table->timestamps();
        });

        Schema::create('bridging_token_kuncis', function (Blueprint $table) {
            $table->id();
            $table->string('sistem', 20)->unique('bridging_token_sistem_uq');
            $table->text('access_token')->nullable();
            $table->dateTime('kedaluwarsa')->nullable();
            $table->text('metadata_lain')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bridging_token_kuncis');
        Schema::dropIfExists('bridging_logs');
    }
};
