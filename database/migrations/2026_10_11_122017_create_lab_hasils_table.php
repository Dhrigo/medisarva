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
        Schema::create('lab_hasils', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lab_order_item_id')->constrained('lab_order_items')->cascadeOnDelete();
            $table->foreignId('lab_order_id')->constrained('lab_orders')->cascadeOnDelete();
            $table->foreignId('lab_parameter_id')->constrained('lab_parameters');

            // Nilai hasil disimpan ganda: teks untuk tampilan ("Negatif",
            // "<0,01"), angka untuk perhitungan abnormal.
            $table->string('nilai', 250)->nullable();
            $table->decimal('nilai_numerik', 12, 4)->nullable();
            $table->string('satuan', 50)->nullable();

            // Bendera dihitung server saat hasil disimpan, tidak diterima dari
            // klien. Lihat App\Services\Lab\PenilaiNilaiLab.
            $table->enum('bendera', [
                'rendah', 'normal', 'tinggi', 'kritis_rendah', 'kritis_tinggi',
            ])->default('normal');

            $table->text('catatan')->nullable();

            $table->dateTime('tanggal_hasil')->nullable();
            $table->foreignId('dimasukan_oleh')->nullable();

            $table->enum('status', ['belum_ada', 'belum_final', 'sudah_final', 'tidak_valid'])
                ->default('belum_ada');

            $table->foreignId('diverifikasi_oleh')->nullable();
            $table->dateTime('tanggal_verifikasi')->nullable();

            $table->timestamps();

            // Satu parameter satu baris hasil per order.
            $table->unique(['lab_order_id', 'lab_parameter_id'], 'lab_hasil_order_parameter_unique');
            $table->index(['bendera']);
            $table->index(['status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lab_hasils');
    }
};
