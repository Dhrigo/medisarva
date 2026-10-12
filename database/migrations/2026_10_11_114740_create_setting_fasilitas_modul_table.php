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
        Schema::create('setting_fasilitas_modul', function (Blueprint $table) {
            $table->id();
            $table->foreignId('setting_fasilitas_id')
                ->constrained('setting_fasilitas')
                ->cascadeOnDelete();
            $table->foreignId('modul_id')
                ->constrained('modul')
                ->cascadeOnDelete();
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->unique(['setting_fasilitas_id', 'modul_id']);
            $table->index(['setting_fasilitas_id', 'aktif']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('setting_fasilitas_modul');
    }
};
