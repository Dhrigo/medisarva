<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visites', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('pendaftaran_id')->nullable();
            $table->unsignedBigInteger('pasien_id')->nullable();
            $table->unsignedBigInteger('dokter_id');
            $table->date('tanggal');
            $table->time('jam')->nullable();
            $table->text('catatan')->nullable();
            $table->string('status', 20)->default('terjadwal');
            $table->unsignedBigInteger('dibuat_oleh')->nullable();
            $table->timestamps();

            $table->index('pendaftaran_id', 'visites_pendaftaran_idx');
            $table->index('pasien_id', 'visites_pasien_idx');
            $table->index('dokter_id', 'visites_dokter_idx');
            $table->index('tanggal', 'visites_tanggal_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visites');
    }
};
