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
        // SIMGOS hanya menyimpan jenis kelamin pada tabel bpjs.peserta
        // (sex enum('L','P')). Tanpa kolom ini, rentang rujukan laboratorium
        // yang berbeda per gender tidak dapat dihitung.
        Schema::table('pasiens', function (Blueprint $table) {
            $table->enum('jenis_kelamin', ['L', 'P'])->nullable()->after('tanggal_lahir');
            $table->index('jenis_kelamin');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pasiens', function (Blueprint $table) {
            $table->dropIndex(['jenis_kelamin']);
            $table->dropColumn('jenis_kelamin');
        });
    }
};
