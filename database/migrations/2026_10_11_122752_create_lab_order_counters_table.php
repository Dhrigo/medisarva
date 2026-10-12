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
        // Penghitung nomor order harian. SIMGOS menggunakan stored function
        // generator.generateNoOrderLab; Apps Clinic memakai penghitung tabel
        // agar tidak bergantung pada function MySQL.
        Schema::create('lab_order_counters', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal')->unique();
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lab_order_counters');
    }
};
