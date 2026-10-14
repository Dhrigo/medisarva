<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dokter_subspesialis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('dokter_id')->index();
            $table->unsignedBigInteger('subspesialis_id')->index();
            $table->boolean('utama')->default(false);
            $table->timestamps();
            $table->unique(['dokter_id', 'subspesialis_id'], 'dokter_subspesialis_unik');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dokter_subspesialis');
    }
};
