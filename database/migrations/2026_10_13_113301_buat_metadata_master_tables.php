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
        Schema::create('master_snomed_cts', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->unique('snomed_kode_uq');
            $table->text('deskripsi')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('master_icd_o_morfologis', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->unique('icd_o_morfologi_uq');
            $table->text('deskripsi')->nullable();
            $table->timestamps();
        });

        Schema::create('master_icd_o_topografis', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->unique('icd_o_topografi_uq');
            $table->text('deskripsi')->nullable();
            $table->timestamps();
        });

        Schema::create('master_negaras', function (Blueprint $table) {
            $table->id();
            // Kode negara ISO-3166 dua huruf.
            $table->string('kode', 2)->unique('negara_kode_uq');
            $table->string('nama', 100);
            $table->timestamps();
        });

        Schema::create('master_tempat_lahirs', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 150);
            $table->timestamps();

            $table->unique('nama', 'tempat_lahir_uq');
        });

        Schema::create('master_jenis_wilayahs', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 60);
            $table->timestamps();

            $table->unique('nama', 'jenis_wilayah_uq');
        });

        Schema::create('master_ppn_penjualans', function (Blueprint $table) {
            $table->id();
            $table->decimal('persen', 6, 2);
            // Hanya satu tarif PPN berlaku pada satu tanggal.
            $table->date('berlaku_mulai')->unique('ppn_mulai_uq');
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('master_rekenings', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique('rekening_kode_uq');
            $table->string('nama', 120);
            $table->string('bank', 60)->nullable();
            $table->timestamps();
        });

        Schema::create('master_ppks', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 12)->unique('ppk_kode_uq');
            $table->string('nama', 150)->nullable();
            $table->string('wilayah', 60)->nullable();
            $table->timestamps();
        });

        Schema::create('master_depo_layanan_farmasis', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 120);
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->unique('nama', 'depo_farmasi_uq');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('master_depo_layanan_farmasis');
        Schema::dropIfExists('master_ppks');
        Schema::dropIfExists('master_rekenings');
        Schema::dropIfExists('master_ppn_penjualans');
        Schema::dropIfExists('master_jenis_wilayahs');
        Schema::dropIfExists('master_tempat_lahirs');
        Schema::dropIfExists('master_negaras');
        Schema::dropIfExists('master_icd_o_topografis');
        Schema::dropIfExists('master_icd_o_morfologis');
        Schema::dropIfExists('master_snomed_cts');
    }
};
