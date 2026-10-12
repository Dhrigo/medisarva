<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menambahkan index lookup rentang rujukan pada instalasi yang sudah ada.
 *
 * Migration `2026_10_11_121641` sempat gagal setelah tabel dibuat karena nama
 * index otomatis melebihi batas 64 karakter MariaDB. Tabel sudah tercatat
 * ada, tetapi index belum pernah terbentuk. Migration tersebut kini memakai
 * nama eksplisit; migration ini menutup kekurangan pada instalasi lama.
 *
 * Dijaga idempoten karena migration asli sudah membuat index pada instalasi
 * baru, sehingga keduanya tidak boleh bentrok.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('lab_rentang_rujukans')) {
            return;
        }

        Schema::table('lab_rentang_rujukans', function (Blueprint $table) {
            if (! Schema::hasIndex('lab_rentang_rujukans', 'lab_rentang_rujukan_idx')) {
                $table->index(
                    ['lab_parameter_id', 'jenis_kelamin', 'usia_min_bulan', 'usia_max_bulan'],
                    'lab_rentang_rujukan_idx'
                );
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('lab_rentang_rujukans')) {
            return;
        }

        Schema::table('lab_rentang_rujukans', function (Blueprint $table) {
            if (Schema::hasIndex('lab_rentang_rujukans', 'lab_rentang_rujukan_idx')) {
                $table->dropIndex('lab_rentang_rujukan_idx');
            }
        });
    }
};
