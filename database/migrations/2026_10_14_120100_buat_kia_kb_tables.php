<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Register KIA (kehamilan/nifas) + kunjungan ANC/PNC/bayi/balita
     * dan peserta KB untuk puskesmas.
     */
    public function up(): void
    {
        Schema::create('kia_registers', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('pasien_id')->index();
            $table->string('nama_ibu', 150);
            $table->date('hpht')->nullable();
            $table->date('hpl')->nullable();
            $table->string('status', 20)->default('hamil');
            $table->string('risiko', 20)->default('rendah');
            $table->timestamps();
        });

        Schema::create('kia_kunjungans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('register_id')->constrained('kia_registers')->cascadeOnDelete();
            $table->date('tanggal');
            $table->string('jenis', 20);
            $table->float('bb')->nullable();
            $table->float('tb')->nullable();
            $table->string('tensi', 20)->nullable();
            $table->integer('djj')->nullable();
            $table->text('keluhan')->nullable();
            $table->string('tindakan', 255)->nullable();
            $table->timestamps();
            $table->index(['register_id', 'tanggal']);
        });

        Schema::create('kb_pesertas', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('pasien_id')->index();
            $table->string('metode', 20);
            $table->date('tanggal_pasang');
            $table->date('kontrol_berikutnya')->nullable();
            $table->string('status', 20)->default('aktif');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kb_pesertas');
        Schema::dropIfExists('kia_kunjungans');
        Schema::dropIfExists('kia_registers');
    }
};
