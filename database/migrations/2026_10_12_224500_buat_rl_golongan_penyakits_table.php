<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Katalog kumpul RL SIRS (meniru `refrl` SIMGOS).
 *
 * 100101 = daftar SMF (untuk RL 3.01-3.10 bedah); 100104 = daftar terperinci
 * golongan sebab penyakit dengan jangkauan kode ICD-10 (RL 4a/4b). Rows
 * bernilai data resmi Kemenkes (sumber: dump SIMGOS produksi) melalui seeder.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rl_golongan_penyakits', function (Blueprint $table) {
            $table->id();

            $table->string('form', 20)->index('rl_katalog_form_idx');

            // Sub-pemakaian dalam satu formulir (meniru IDJENISRL refrl):
            // RL 4a dan 4b memakai baris daftar yang berbeda sedikit.
            $table->unsignedTinyInteger('id_jenis');

            $table->unsignedSmallInteger('urut');

            $table->text('deskripsi');

            $table->string('kode', 120)->nullable();
            $table->string('kode_hirarki', 120)->nullable();

            // Jangkauan ICD-10 sesuai format resmi SIRS (mis. A09,
            // A06.0-3.5-9, hingga rentang gabungan panjang).
            $table->string('kode_icd', 300)->nullable();

            $table->unique(['form', 'id_jenis', 'urut'], 'rl_katalog_unik');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rl_golongan_penyakits');
    }
};
