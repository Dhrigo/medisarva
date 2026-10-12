<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pelayanan_soap_dokter_obats', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('nomor_rm', 255);
            $table->string('nama', 255);
            $table->string('no_rawat', 255);
            $table->string('seks', 255);
            $table->string('penjamin', 255);
            $table->string('penanda', 255);
            $table->string('nama_obat', 255);
            $table->string('jumlah_diberikan', 255)->nullable();
            $table->string('instruksi', 255);
            $table->string('signa', 255);
            $table->string('satuan_gudang', 255);
            $table->string('satuan_signa', 255)->nullable();
            $table->string('penggunaan', 255);
            $table->string('dtd', 255)->nullable();
            $table->string('dtd_mode', 255)->nullable();
            $table->date('tanggal_lahir');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('pelayanan_soap_dokter_obats');
    }
};
