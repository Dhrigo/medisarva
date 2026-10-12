<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Finalisasi kunjungan pada pendaftaran.
 *
 * SIMGOS menyimpan finalisasi kunjungan pada tabel kunjungan dengan kolom
 * FINAL_HASIL, FINAL_HASIL_OLEH, dan FINAL_HASIL_TANGGAL yang terisi otomatis
 * pada `KunjunganResource.php:469-478`. Tabel `pendaftarans` pada instalasi ini
 * tidak memiliki kolom tersebut, sehingga finalisasi tidak dapat dicatat.
 *
 * Kolom `tanggal_pulang` ikut ditambahkan karena gerbang keselamatan butuh
 * batas tanggal tindakan: tanggal tindakan tidak boleh melewati tanggal pulang.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pendaftarans', function (Blueprint $table): void {
            $table->dateTime('tanggal_pulang')->nullable()->after('tanggal_kujungan');
            $table->boolean('final_hasil')->default(false)->after('alasan_batal');
            $table->unsignedBigInteger('final_hasil_oleh')->nullable()->after('final_hasil');
            $table->dateTime('final_hasil_tanggal')->nullable()->after('final_hasil_oleh');

            $table->index('final_hasil', 'pendaftarans_final_idx');
        });
    }

    public function down(): void
    {
        Schema::table('pendaftarans', function (Blueprint $table): void {
            $table->dropIndex('pendaftarans_final_idx');
            $table->dropColumn(['tanggal_pulang', 'final_hasil', 'final_hasil_oleh', 'final_hasil_tanggal']);
        });
    }
};
