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
        Schema::create('loket_assignments', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_register')->index();
            $table->unsignedBigInteger('monitor_loket_id')->index();
            $table->integer('status')->default(1); // 1: Menunggu, 2: Dilayani, 3: Selesai
            $table->timestamp('assigned_at')->nullable();
            $table->timestamps();

            // Indexes for performance
            $table->index(['monitor_loket_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('loket_assignments');
    }
};
