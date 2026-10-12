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
        Schema::create('monitor_lokets', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->comment('Nama loket untuk ditampilkan di monitor (A, B, Loket 1, dll)');
            $table->enum('kategori', ['pendaftaran', 'perawat', 'dokter'])->comment('Kategori monitor');
            $table->unsignedBigInteger('poli_id')->nullable()->comment('Poli assignment untuk kategori dokter');
            $table->boolean('is_active')->default(true)->comment('Status aktif');
            $table->integer('urutan')->default(0)->comment('Urutan tampil');
            $table->timestamps();

            // Foreign key untuk poli (optional)
            $table->foreign('poli_id')->references('id')->on('polis')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('monitor_lokets');
    }
};
