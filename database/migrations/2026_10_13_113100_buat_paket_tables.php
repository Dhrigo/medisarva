<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Paket layanan: bundel tindakan, farmasi, akomodasi, alat, dan lainnya
 * beserta pembagian tarifnya.
 *
 * Master paket digunakan untuk menjual rangkaian layanan sebagai satu harga
 * total. Total dihitung ulang dari SUM(harga * qty) setiap detil, sedangkan
 * distribusi memecah tarif menjadi kategori pembagi (prosedur bedah, obat,
 * kamar, dsb.) dengan batas akumulasi 100 persen.
 */
return new class extends Migration
{
    /**
     * Calon baris komponen paket.
     */
    public function up(): void
    {
        Schema::create('master_pakets', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 150);
            $table->text('deskripsi')->nullable();
            $table->decimal('total', 14, 2)->default(0);
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->unique('nama', 'paket_nama_uq');
        });

        Schema::create('master_paket_detils', function (Blueprint $table) {
            $table->id();
            $table->foreignId('paket_id')->constrained('master_pakets')->cascadeOnDelete();
            $table->enum('jenis', ['tindakan', 'farmasi', 'akomodasi', 'alat', 'lainnya']);
            $table->foreignId('tindakan_id')->nullable()->constrained('tindakans')->nullOnDelete();
            $table->string('label', 150)->nullable();
            $table->integer('qty')->default(1);
            $table->decimal('harga', 14, 2);
            $table->string('nomor_sk')->nullable();
            $table->date('tanggal_sk')->nullable();
            $table->timestamps();

            $table->index('paket_id', 'paket_detil_paket_idx');
        });

        Schema::create('master_paket_distribusis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('paket_id')->constrained('master_pakets')->cascadeOnDelete();
            $table->string('jenis', 40);
            $table->decimal('persen', 7, 2);
            $table->string('nomor_sk')->nullable();
            $table->date('tanggal_sk')->nullable();
            $table->timestamps();

            $table->index('paket_id', 'paket_distribusi_paket_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('master_paket_distribusis');
        Schema::dropIfExists('master_paket_detils');
        Schema::dropIfExists('master_pakets');
    }
};
