<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tiga vendor LIS yang dianalisis di node-58, ditambah hasil masuk.
 *
 * SIMGOS menyimpan mapping kode vendor ke kolom format; Apps Klinik
 * menyimpan status aktif dan jejak host, sehingga satu instalasi dapat
 * mengaktifkan vendor yang benar tanpa menyunting kode.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lis_vendors', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 60);
            $table->string('kode_scheduler', 40)->nullable();
            $table->boolean('aktif')->default(false);
            $table->string('host', 191)->nullable();
            $table->timestamps();

            $table->unique(['nama', 'kode_scheduler'], 'lis_vendor_unik');
        });

        Schema::create('lis_hasil_masuk_log', function (Blueprint $table) {
            $table->id();

            $table->foreignId('lis_vendor_id')
                ->constrained('lis_vendors', 'id', 'lis_hasil_vendor_fk')
                ->cascadeOnDelete();

            $table->string('no_sep', 30)->nullable();
            $table->string('no_rm', 30)->nullable();
            $table->string('kode_test_vendor', 50)->nullable();
            $table->string('kode_test_his', 50)->nullable();

            $table->text('nilai_mentah')->nullable();
            $table->text('nilai_tererminologi_kode')->nullable();

            $table->boolean('berhasil_dipetakan')->default(false);
            $table->string('pesan_petakan', 191)->nullable();
            $table->unsignedBigInteger('user_input')->nullable();

            $table->timestamps();

            $table->index('berhasil_dipetakan', 'lis_hasil_berhasil_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lis_hasil_masuk_log');
        Schema::dropIfExists('lis_vendors');
    }
};
