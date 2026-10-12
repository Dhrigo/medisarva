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
        Schema::create('lab_orders', function (Blueprint $table) {
            $table->id();
            $table->string('nomor', 21)->unique();

            $table->foreignId('pendaftaran_id')->constrained('pendaftarans');
            $table->foreignId('pasien_id')->constrained('pasiens');

            $table->foreignId('dokter_id')->nullable();
            $table->dateTime('tanggal')->useCurrent();

            // CITO: order yang harus diproses segera.
            $table->boolean('cito')->default(false);

            $table->string('icd10', 20)->nullable();
            $table->text('catatan')->nullable();

            // Status memakai nilai enum agar tidak ada angka tanpa arti.
            $table->enum('status', [
                'draft', 'dikirim', 'sedang_diproses', 'selesai', 'dibatalkan',
            ])->default('draft');

            $table->foreignId('dibuat_oleh')->nullable();
            $table->foreignId('diperbarui_oleh')->nullable();
            $table->timestamps();

            $table->index(['pendaftaran_id', 'status']);
            $table->index('tanggal');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lab_orders');
    }
};
