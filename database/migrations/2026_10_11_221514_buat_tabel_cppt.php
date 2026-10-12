<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CPPT (Catatan Perkembangan Pasien Terintegrasi).
 *
 * SIMGOS menyimpan CPPT sebagai entri SOAP dengan dua gerbang, tetapi entri yang
 * sudah terverifikasi tetap dapat disunting tanpa jejak. Apps Klinik menutup itu:
 * setiap entri bersifat tambah saja setelah final, koreksi ditulis sebagai entri
 * baru yang merujuk entri lama.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cppts', function (Blueprint $table) {
            $table->id();

            $table->foreignId('pendaftaran_id')
                ->constrained('pendaftarans')
                ->cascadeOnDelete();

            $table->foreignId('pasien_id')->nullable()->constrained('pasiens')->nullOnDelete();

            // Profesional pelaksana yang menulis entri.
            $table->unsignedBigInteger('oleh')->nullable();

            // draf | final
            $table->string('status', 20)->default('draf');

            $table->text('subjektif')->nullable();
            $table->text('objektif')->nullable();
            $table->text('asesmen')->nullable();
            $table->text('rencana')->nullable();

            // Koreksi merujuk entri lama agar riwayat tidak hilang.
            $table->unsignedBigInteger('mengoreksi_cppt_id')->nullable();

            // Jejak verifikasi DPJP.
            $table->unsignedBigInteger('diverifikasi_oleh')->nullable();
            $table->dateTime('diverifikasi_pada')->nullable();

            $table->timestamps();

            $table->index('pendaftaran_id', 'cppts_pendaftaran_idx');
            $table->index('status', 'cppts_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cppts');
    }
};
