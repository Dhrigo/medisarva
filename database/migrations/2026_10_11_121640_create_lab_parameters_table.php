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
        Schema::create('lab_parameters', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 50)->unique();
            $table->string('nama', 150);
            $table->string('satuan', 50)->nullable();

            $table->string('loinc', 50)->nullable()->comment('Kode LOINC untuk interoperabilitas FHIR');
            $table->string('metode', 100)->nullable()->comment('Metode pemeriksaan, mis. GDS, enzymatic');

            // Parameter nonnumerik tidak memiliki rentang rujukan numerik.
            $table->boolean('numerik')->default(true);
            $table->boolean('aktif')->default(true);

            $table->unsignedSmallInteger('urutan')->default(0);
            $table->timestamps();

            $table->index('aktif');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lab_parameters');
    }
};
