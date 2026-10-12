<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Drop old tables that are no longer needed
        Schema::dropIfExists('pelayanan_rujukans');
        Schema::dropIfExists('rujukans');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Recreate rujukans table if rollback is needed
        Schema::create('rujukans', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('nomor_rm')->index();
            $table->string('nomor_register')->index();
            $table->string('penjamin')->nullable();
            $table->string('jenis_rujukan')->nullable();
            $table->string('tujuan_rujukan');
            $table->string('opsi_rujukan');
            $table->string('sarana')->nullable();
            $table->string('kategori_rujukan')->nullable();
            $table->string('alasanTacc')->nullable();
            $table->string('spesialis')->nullable();
            $table->string('sub_spesialis')->nullable();
            $table->date('tanggal_rujukan')->nullable();
            $table->string('tujuan_rujukan_spesialis')->nullable();
            $table->string('igd_rujukan_khusus')->nullable();
            $table->string('subspesialis_khusus')->nullable();
            $table->date('tanggal_rujukan_khusus')->nullable();
            $table->string('tujuan_rujukan_khusus')->nullable();
            $table->text('rujukan_lanjut')->nullable();
            $table->string('source')->default('manual');
            $table->timestamps();
        });

        // Recreate pelayanan_rujukans table if rollback is needed
        Schema::create('pelayanan_rujukans', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('nomor_rm', 255)->nullable();
            $table->string('no_rawat', 255)->nullable();
            $table->string('penjamin', 255)->nullable();
            $table->string('tujuan_rujukan', 255)->nullable();
            $table->string('opsi_rujukan', 255)->nullable();
            $table->string('tanggal_rujukan', 255)->nullable();
            $table->string('sarana', 255)->nullable();
            $table->string('rujukan_lanjut', 255)->nullable();
            $table->string('sub_spesialis', 255)->nullable();
            $table->string('user_input_id')->nullable();
            $table->string('user_input_name')->nullable();
            $table->timestamps();
        });
    }
};
