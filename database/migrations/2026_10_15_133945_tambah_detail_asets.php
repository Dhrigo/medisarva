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
        Schema::table('akun_aset_inventaris', function (Blueprint $table) {
            $table->string('lokasi', 120)->nullable()->after('umur_tahun');
            $table->string('kondisi', 20)->default('baik')->after('lokasi');
        });

        Schema::create('akun_aset_opnames', function (Blueprint $table) {
            $table->id();

            $table->foreignId('aset_id')
                ->constrained('akun_aset_inventaris')
                ->cascadeOnDelete();

            $table->date('tanggal');
            $table->boolean('fisik_ada')->default(true);
            $table->string('kondisi', 20);
            $table->string('petugas', 120)->nullable();
            $table->string('catatan')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('akun_aset_opnames');

        Schema::table('akun_aset_inventaris', function (Blueprint $table) {
            $table->dropColumn(['lokasi', 'kondisi']);
        });
    }
};
