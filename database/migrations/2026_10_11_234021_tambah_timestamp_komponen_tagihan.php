<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Timestamp untuk tabel komponen tagihan.
 *
 * Lupa pada migration awal; model memakai Eloquent yang selalu menyentuh
 * timestamp sehingga penyimpanan gagal pada tabel tanpa kolom ini.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pembayaran_tagihan_komponens', function (Blueprint $table): void {
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::table('pembayaran_tagihan_komponens', function (Blueprint $table): void {
            $table->dropTimestamps();
        });
    }
};
