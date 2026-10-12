<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lisensi tenaga medis: STR, SIP, SP, dan SIK.
 *
 * SIMGOS menyimpan STR/SIP/SP pada `general/doktersmf` tetapi tidak pernah
 * menegakkan masa berlakunya. Apps Klinik menyimpan tanggal berlaku/berakhir
 * dengan indeks agar dapat diperingatkan dan ditegakkan: pelayanan berikatan
 * STR aktif.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sdm_lisensis', function (Blueprint $table) {
            $table->id();

            $table->foreignId('dokter_id')
                ->constrained('dokters')
                ->cascadeOnDelete();

            // STR | SIP | SP | SIK
            $table->enum('jenis', ['str', 'sip', 'sp', 'sik']);

            $table->string('nomor', 100);
            $table->string('penerbit', 100)->nullable();

            $table->date('mulai')->nullable();
            $table->date('berakhir')->nullable();

            $table->text('catatan')->nullable();

            $table->timestamps();

            $table->unique(['dokter_id', 'jenis', 'nomor'], 'sdm_lisensi_unik_uq');
            $table->index(['jenis', 'berakhir'], 'sdm_lisensi_berakhir_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sdm_lisensis');
    }
};
