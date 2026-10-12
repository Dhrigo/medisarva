<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Catatan triase IGD.
 *
 * SIMGOS menyimpan triase sebagai JSON pada tabel triage yang tidak pernah
 * divalidasi server; tingkat triase bisa diisi tanpa dasar. Tabel ini
 * menegakkan aturan: tanda vital diisi sebagai kolom angka, skor dihitung
 * server, dan tingkat triase wajib didukung kriteria yang ditandai.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('triases', function (Blueprint $table) {
            $table->id();

            $table->foreignId('pendaftaran_id')
                ->constrained('pendaftarans')
                ->cascadeOnDelete();

            $table->foreignId('pasien_id')->nullable()->constrained('pasiens')->nullOnDelete();

            // Komponen GCS yang diisi petugas; totalnya dihitung server.
            $table->unsignedTinyInteger('gcs_mata')->nullable();
            $table->unsignedTinyInteger('gcs_verbal')->nullable();
            $table->unsignedTinyInteger('gcs_motorik')->nullable();
            $table->unsignedTinyInteger('gcs')->nullable();

            $table->string('kesadaran', 30)->nullable();

            // Tanda vital utama sebagai angka, bukan varchar seperti tabel SOAP lama.
            $table->unsignedSmallInteger('sistolik')->nullable();
            $table->unsignedSmallInteger('diastolik')->nullable();
            $table->unsignedSmallInteger('frek_nafas')->nullable();
            $table->unsignedSmallInteger('frek_nadi')->nullable();
            $table->decimal('suhu', 4, 1)->nullable();
            $table->unsignedSmallInteger('saturasi')->nullable();
            $table->unsignedTinyInteger('skala_nyeri')->nullable();

            // resusitasi | emergency | urgent | less_urgent | non_urgent | doa
            $table->string('tingkat', 20)->nullable();
            $table->string('alasan_tingkat', 500)->nullable();

            $table->boolean('final')->default(false);
            $table->unsignedBigInteger('dibuat_oleh')->nullable();
            $table->unsignedBigInteger('final_oleh')->nullable();
            $table->dateTime('final_pada')->nullable();

            $table->timestamps();

            $table->index('pendaftaran_id', 'triases_pendaftaran_idx');
            $table->index('tingkat', 'triases_tingkat_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('triases');
    }
};
