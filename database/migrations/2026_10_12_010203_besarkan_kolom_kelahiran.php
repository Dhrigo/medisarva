<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kolom kelahiran yang sempit.
 *
 * Berat bayi bisa sampai lebih dari 255 gram; panjang bisa lebih dari 255 cm
 * bila unit salah. Keduanya lebih tepat unsigned small integer.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kelahirans', function (Blueprint $table): void {
            $table->unsignedSmallInteger('berat_gram')->nullable()->change();
            $table->unsignedSmallInteger('panjang_cm')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('kelahirans', function (Blueprint $table): void {
            $table->unsignedTinyInteger('berat_gram')->nullable()->change();
            $table->unsignedTinyInteger('panjang_cm')->nullable()->change();
        });
    }
};
