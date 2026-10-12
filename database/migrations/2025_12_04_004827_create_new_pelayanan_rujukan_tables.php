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
        // Create pelayanan_rujukan table (Header/Master)
        Schema::create('pelayanan_rujukan', function (Blueprint $table) {
            $table->bigIncrements('id');

            // Data Awal/Identitas
            $table->string('nomor_rm')->index();
            $table->string('nomor_register')->index();
            $table->string('penjamin')->nullable();
            $table->date('tanggal_rujukan')->nullable();

            // User tracking
            $table->string('user_input_id')->nullable();
            $table->string('user_input_name')->nullable();

            $table->timestamps();
        });

        // Create pelayanan_rujukan_detail table (Detail & Response BPJS)
        Schema::create('pelayanan_rujukan_detail', function (Blueprint $table) {
            $table->bigIncrements('id');

            // Foreign Key
            $table->unsignedBigInteger('pelayanan_rujukan_id');
            $table->foreign('pelayanan_rujukan_id')
                ->references('id')
                ->on('pelayanan_rujukan')
                ->onDelete('cascade');

            // Detail Rujukan
            $table->string('jenis_rujukan')->nullable();
            $table->string('tujuan_rujukan')->nullable();
            $table->string('opsi_rujukan')->nullable();

            // Rujukan Spesialis
            $table->string('sarana')->nullable();
            $table->string('kategori_rujukan')->nullable();
            $table->string('alasanTacc')->nullable();
            $table->string('spesialis')->nullable();
            $table->string('sub_spesialis')->nullable();
            $table->string('tujuan_rujukan_spesialis')->nullable();

            // Rujukan Khusus
            $table->string('igd_rujukan_khusus')->nullable();
            $table->string('subspesialis_khusus')->nullable();
            $table->date('tanggal_rujukan_khusus')->nullable();
            $table->string('tujuan_rujukan_khusus')->nullable();

            // Informasi Faskes Tujuan
            $table->string('nama_faskes')->nullable(); // Nama faskes tujuan
            $table->text('alamat_faskes')->nullable(); // Alamat faskes
            $table->string('kelas')->nullable(); // Kelas faskes (A, B, C, D)
            $table->string('kecamatan')->nullable(); // Kecamatan faskes
            $table->string('jarak')->nullable(); // Jarak dalam km
            $table->string('jam_buka')->nullable(); // Jam operasional (14:00 - 16:00)

            // Data BPJS
            $table->text('rujukan_lanjut')->nullable(); // JSON payload untuk BPJS
            $table->string('kode_sip')->nullable(); // Response kode SIP dari BPJS
            $table->text('response_bpjs')->nullable(); // Full response BPJS (JSON)

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pelayanan_rujukan_detail');
        Schema::dropIfExists('pelayanan_rujukan');
    }
};
