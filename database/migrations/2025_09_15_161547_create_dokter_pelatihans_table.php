<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dokter_pelatihans', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('dokter_id');
            $table->string('nama_pelatihan', 255);
            $table->string('penyelenggara', 255)->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->string('nomor_sertifikat', 255)->nullable();
            $table->string('file_sertifikat', 255)->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index(['dokter_id'], 'dokter_pelatihans_dokter_id_foreign');
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('dokter_pelatihans');
    }
};
