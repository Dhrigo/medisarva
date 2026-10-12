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
        // Drop existing odontogram tables
        Schema::dropIfExists('odontogram_details');
        Schema::dropIfExists('odontogram');

        // Create new odontogram table
        Schema::create('odontogram', function (Blueprint $table) {
            $table->id();
            $table->string('user_input')->nullable(); // User yang input data
            $table->string('nomor_rm')->nullable(); // Nomor RM pasien
            $table->string('nama')->nullable(); // Nama pasien
            $table->string('no_rawat')->nullable(); // Nomor rawat pasien
            $table->string('seks')->nullable(); // Jenis kelamin pasien
            $table->string('penjamin')->nullable(); // Penjamin pasien
            $table->date('tanggal_lahir')->nullable(); // Tanggal lahir pasien
            $table->string('tooth_number'); // Nomor gigi (11, 12, 13, dll)
            $table->string('diagnosis_code')->nullable(); // Kode diagnosa ICD-10
            $table->string('diagnosis_name')->nullable(); // Nama diagnosa
            $table->string('procedure_code')->nullable(); // Kode prosedur ICD-9
            $table->string('procedure_name')->nullable(); // Nama prosedur
            $table->timestamps();

            // Indexes for better performance
            $table->index('no_rawat');
            $table->index('tooth_number');
            $table->index(['no_rawat', 'tooth_number']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drop new table
        Schema::dropIfExists('odontogram');

        // Recreate old tables (if needed for rollback)
        // Note: You might need to adjust this based on your old table structure
        Schema::create('odontogram', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
        });

        Schema::create('odontogram_details', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
        });
    }
};
