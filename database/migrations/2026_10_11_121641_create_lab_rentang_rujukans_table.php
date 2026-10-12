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
        Schema::create('lab_rentang_rujukans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lab_parameter_id')
                ->constrained('lab_parameters')
                ->cascadeOnDelete();

            // null berarti berlaku untuk semua jenis kelamin.
            $table->enum('jenis_kelamin', ['L', 'P'])->nullable();

            // Batas rentang usia dalam bulan. null berarti tanpa batas sisi itu.
            $table->unsignedSmallInteger('usia_min_bulan')->nullable();
            $table->unsignedSmallInteger('usia_max_bulan')->nullable();

            // Rentang normal. null pada salah satu sisi berarti terbuka.
            $table->decimal('nilai_min', 12, 4)->nullable();
            $table->decimal('nilai_max', 12, 4)->nullable();

            // Ambang kritis. Berada di luar rentang normal sehingga biasanya
            // di luar nilai_min / nilai_max.
            $table->decimal('nilai_min_kritis', 12, 4)->nullable();
            $table->decimal('nilai_max_kritis', 12, 4)->nullable();

            $table->text('catatan')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            // Nama index ditulis eksplisit. Nama otomatis dari empat kolom ini
            // mencapai 87 karakter dan ditolak MariaDB (batas 64 karakter).
            $table->index(
                ['lab_parameter_id', 'jenis_kelamin', 'usia_min_bulan', 'usia_max_bulan'],
                'lab_rentang_rujukan_idx'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lab_rentang_rujukans');
    }
};
