<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Penanda untuk pembalikan baris ledger.
 *
 * Tanpa penanda ini, `kembalikan()` selalu mencari seluruh mutasi `keluar`
 * untuk sebuah resep. Pengembalian yang dipanggil dua kali akan mengembalikan
 * batch yang sama dua kali sehingga stok berlipat ganda. Kolom `dibalik_oleh`
 * menunjuk ke baris penyesuaian yang telah membalik baris keluar, sehingga
 * pembalikan tidak mungkin terjadi dua kali.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('apotek_stok_mutasi', function (Blueprint $table) {
            $table->unsignedBigInteger('dibalik_oleh')->nullable()->after('referensi_ref');
            $table->index('dibalik_oleh', 'apotek_stok_mutasi_balik_idx');
        });
    }

    public function down(): void
    {
        Schema::table('apotek_stok_mutasi', function (Blueprint $table) {
            $table->dropIndex('apotek_stok_mutasi_balik_idx');
            $table->dropColumn('dibalik_oleh');
        });
    }
};
