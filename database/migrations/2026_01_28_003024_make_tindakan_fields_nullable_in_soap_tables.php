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
        Schema::table('pelayanan_soap_dokter_tindakans', function (Blueprint $table) {
            $table->string('jenis_tindakan', 255)->nullable()->change();
            $table->string('jenis_pelaksana', 255)->nullable()->change();
            $table->string('harga', 255)->nullable()->change();
        });

        Schema::table('pelayanan_soap_bidan_tindakans', function (Blueprint $table) {
            $table->string('jenis_tindakan', 255)->nullable()->change();
            $table->string('jenis_pelaksana', 255)->nullable()->change();
            $table->string('harga', 255)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pelayanan_soap_dokter_tindakans', function (Blueprint $table) {
            $table->string('jenis_tindakan', 255)->nullable(false)->change();
            $table->string('jenis_pelaksana', 255)->nullable(false)->change();
            $table->string('harga', 255)->nullable(false)->change();
        });

        Schema::table('pelayanan_soap_bidan_tindakans', function (Blueprint $table) {
            $table->string('jenis_tindakan', 255)->nullable(false)->change();
            $table->string('jenis_pelaksana', 255)->nullable(false)->change();
            $table->string('harga', 255)->nullable(false)->change();
        });
    }
};
