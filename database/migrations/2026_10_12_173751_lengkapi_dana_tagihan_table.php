<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Melengkapi domain pembayaran: piutang, deposit, diskon, dan virtual account.
 *
 * SIMGOS memisahkan diskon dokter dari diskon administrasi (getTotalDiskonDokter
 * versus getTotalDiskon) dan kasir mengelola deposit. SIMGOS menyiapkan tabel
 * virtual account tanpa integrasi bank sama sekali; Apps Klinik memulihkan
 * struktur yang sama dan menegakkan aturan statusnya di server.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pembayaran_piutangs', function (Blueprint $table) {
            $table->id();

            $table->string('nomor', 30)->unique('pembayaran_piutang_nomor_uq');

            // Pasien diarsipkan dari DB: piutang tetap tercatat via nomor.
            $table->foreignId('pasien_id')
                ->nullable()
                ->constrained('pasiens')
                ->nullOnDelete();
            $table->foreignId('pembayaran_tagihan_id')
                ->nullable()
                ->constrained('pembayaran_tagihans')
                ->nullOnDelete();

            $table->decimal('total', 14, 2);
            $table->decimal('terbayar', 14, 2)->default(0);

            // terbuka | selesai | batal
            $table->enum('status', ['terbuka', 'selesai', 'batal'])->default('terbuka');

            $table->dateTime('tanggal');
            $table->text('keterangan')->nullable();

            $table->unsignedBigInteger('buat_oleh')->nullable();

            $table->timestamps();
        });

        Schema::create('pembayaran_piutang_angsurans', function (Blueprint $table) {
            $table->id();

            $table->foreignId('pembayaran_piutang_id')
                ->constrained('pembayaran_piutangs')
                ->cascadeOnDelete();

            $table->unsignedTinyInteger('urutan');

            $table->decimal('nominal', 14, 2);
            $table->dateTime('tanggal');

            $table->unsignedBigInteger('petugas')->nullable();

            // Angsuran tidak boleh terhapus catatan: hanya piutang yang batal.
            $table->unique(['pembayaran_piutang_id', 'urutan'], 'pembayaran_angsur_urutan_uq');

            $table->timestamps();
        });

        Schema::create('pembayaran_deposits', function (Blueprint $table) {
            $table->id();

            $table->string('nomor', 30)->unique('pembayaran_deposit_nomor_uq');

            $table->foreignId('pasien_id')
                ->nullable()
                ->constrained('pasiens')
                ->nullOnDelete();

            // setor | tarik
            $table->enum('jenis', ['setor', 'tarik'])->default('setor');

            $table->decimal('nominal', 14, 2);

            // Saldo berjalan pasien setelah peristiwa ini.
            $table->decimal('saldo', 14, 2);

            $table->dateTime('tanggal');

            $table->string('referensi', 191)->nullable();
            $table->unsignedBigInteger('petugas')->nullable();

            $table->timestamps();
        });

        Schema::create('pembayaran_diskons', function (Blueprint $table) {
            $table->id();

            $table->foreignId('pembayaran_tagihan_id')
                ->constrained('pembayaran_tagihans')
                ->cascadeOnDelete();

            // umum | administrasi | dokter | sarana | paramedis
            // (pemetaan getTotalDiskon* SIMGOS).
            $table->enum('jenis', ['umum', 'administrasi', 'dokter', 'sarana', 'paramedis']);

            $table->unsignedBigInteger('dokter_id')->nullable();

            $table->decimal('total', 14, 2);
            $table->text('alasan');

            $table->unsignedBigInteger('petugas')->nullable();

            $table->timestamps();
        });

        Schema::create('pembayaran_virtual_accounts', function (Blueprint $table) {
            $table->id();

            $table->string('nomor', 40)->unique('pembayaran_va_nomor_uq');

            $table->foreignId('pembayaran_tagihan_id')
                ->nullable()
                ->constrained('pembayaran_tagihans')
                ->nullOnDelete();

            $table->foreignId('pasien_id')
                ->nullable()
                ->constrained('pasiens')
                ->nullOnDelete();

            $table->string('akun', 30);
            $table->string('sub_akun', 10)->nullable();

            $table->decimal('nominal', 14, 2);

            $table->string('bank', 40)->nullable();

            // terbit | dibayar | kedaluwarsa | batal
            $table->enum('status', ['terbit', 'dibayar', 'kedaluwarsa', 'batal'])->default('terbit');

            $table->dateTime('berakhir_pada')->nullable();
            $table->dateTime('dibayar_pada')->nullable();
            $table->decimal('dibayar_nominal', 14, 2)->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran_virtual_accounts');
        Schema::dropIfExists('pembayaran_diskons');
        Schema::dropIfExists('pembayaran_deposits');
        Schema::dropIfExists('pembayaran_piutang_angsurans');
        Schema::dropIfExists('pembayaran_piutangs');
    }
};
