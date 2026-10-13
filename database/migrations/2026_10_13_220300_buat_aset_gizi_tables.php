<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel aset & inventaris klinik serta pesanan gizi pasien.
 *
 * Aset mencatat barang inventaris yang dimiliki klinik beserta riwayat
 * perpindahan lokasinya. Depresiasi garis lurus 5% per tahun (maksimal 20
 * tahun) dihitung pada layanan, bukan konstrain DB.
 *
 * Gizi mencatat menu per hari dan pesanan makan pasien; menu boleh kosong
 * agar pesanan tetap tercatat walau menu hari itu belum ditetapkan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('akun_aset_inventaris', function (Blueprint $table) {
            $table->id();

            $table->string('nomor', 30);
            $table->string('nama', 150);
            $table->string('kategori', 60);
            $table->decimal('harga_beli', 14, 2)->default(0);

            $table->string('nomor_dokumen', 40)->nullable();
            $table->boolean('dipakai')->default(true);
            $table->date('tanggal_terima')->nullable();
            $table->unsignedInteger('umur_tahun')->nullable();

            $table->timestamps();

            $table->unique('nomor', 'aset_nomor_uq');
        });

        Schema::create('akun_aset_pindahs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('aset_id')
                ->constrained('akun_aset_inventaris')
                ->cascadeOnDelete();

            $table->string('lokasi_baru', 120);
            $table->date('tanggal');
            $table->string('catatan')->nullable();

            $table->timestamps();
        });

        Schema::create('gizi_menu_makans', function (Blueprint $table) {
            $table->id();

            $table->string('nama', 120);
            $table->string('hari', 10);
            $table->string('jenis', 20);
            $table->decimal('harga', 14, 2)->default(0);

            $table->timestamps();
        });

        Schema::create('gizi_pesan_makans', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('nomor_register', 60)->nullable();
            $table->string('pasien', 150)->nullable();

            $table->date('tanggal');

            $table->foreignId('menu_id')
                ->nullable()
                ->constrained('gizi_menu_makans')
                ->nullOnDelete();

            $table->string('label', 120)->nullable();
            $table->unsignedInteger('jumlah')->default(1);
            $table->string('catatan')->nullable();

            $table->timestamps();

            $table->index('tanggal');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gizi_pesan_makans');
        Schema::dropIfExists('gizi_menu_makans');
        Schema::dropIfExists('akun_aset_pindahs');
        Schema::dropIfExists('akun_aset_inventaris');
    }
};
