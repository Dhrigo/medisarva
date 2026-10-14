<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gizi_acuans', function (Blueprint $table) {
            $table->id();
            $table->integer('bulan');
            $table->float('bb_median_l');
            $table->float('bb_median_p');
            $table->float('tb_median_l');
            $table->float('tb_median_p');
            $table->timestamps();

            $table->unique('bulan', 'gizi_acuan_bulan_uq');
        });

        Schema::create('gizi_penimbangans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('pasien_id');
            $table->date('tanggal');
            $table->integer('umur_bulan');
            $table->string('jk', 10);
            $table->float('bb');
            $table->float('tb')->nullable();
            $table->string('status_bb_u', 20)->nullable();
            $table->string('status_tb_u', 20)->nullable();
            $table->string('status_bb_tb', 20)->nullable();
            $table->string('petugas', 100)->nullable();
            $table->timestamps();

            $table->index('pasien_id', 'gizi_penimbangans_pasien_idx');
            $table->index(['pasien_id', 'tanggal'], 'gizi_penimbangans_pasien_tanggal_idx');
        });

        Schema::create('kesling_pemeriksaans', function (Blueprint $table) {
            $table->id();
            $table->string('jenis', 20);
            $table->string('lokasi', 150);
            $table->date('tanggal');
            $table->string('hasil', 20);
            $table->text('tindak_lanjut')->nullable();
            $table->string('petugas', 100)->nullable();
            $table->timestamps();

            $table->index(['jenis', 'tanggal'], 'kesling_pemeriksaans_jenis_tanggal_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kesling_pemeriksaans');
        Schema::dropIfExists('gizi_penimbangans');
        Schema::dropIfExists('gizi_acuans');
    }
};
