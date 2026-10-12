<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Antrean sinkronisasi resource FHIR R4 ke Satu Sehat.
 *
 * SIMGOS memakai mekanisme refId + statusRequest per tabel resource (kemkes-ihs)
 * yang idempoten dan dapat diulang. Apps Klinik membawa pola pada satu tabel
 * generik antrean dengan status eksplisit:
 * 200/201 -> selesai, 409 -> selesai (ref milik pemegang sudah ada),
 * 400 -> gagal permanen (bukan selesai seperti SIMGOS),
 * lainnya -> tetap menunggu supaya diulang.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kemkes_sinkrons', function (Blueprint $table) {
            $table->id();

            // patient | encounter | observation | condition | service_request
            // | medication_request | practitioner | organization | location
            // | consent
            $table->string('resource', 40);

            // Pengenal lokal, mis. "pendaftaran:12" supaya idempoten.
            $table->string('kunci_lokal', 191);

            // ID dari Satu Sehat setelah berjaya.
            $table->string('ref_id', 50)->nullable();

            // menunggu | selesai | gagal_permanen
            $table->enum('status_request', ['menunggu', 'selesai', 'gagal_permanen'])
                ->default('menunggu');

            $table->json('payload')->nullable();
            $table->json('respons')->nullable();

            $table->unsignedInteger('kode_http')->nullable();
            $table->dateTime('kirim_pada')->nullable();

            $table->unsignedTinyInteger('percobaan')->default(0);

            $table->timestamps();

            $table->unique(['resource', 'kunci_lokal'], 'kemkes_sinkron_idempoten_uq');
            $table->index(['status_request', 'resource'], 'kemkes_sinkron_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kemkes_sinkrons');
    }
};
