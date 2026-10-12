<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Hasil grouping INA-CBG per tagihan.
 *
 * SIMGOS menyimpan hasil grouper pada `inacbg.hasil_grouping` di sisi DB
 * eksternal. Apps Klinik memakai lokal + audit: total 16 kategori komponen
 * dibandingkan tarif katalog; selisih jadi tanggungan pasien.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inacbg_groupings', function (Blueprint $table) {
            $table->id();

            $table->foreignId('pendaftaran_id')
                ->constrained('pendaftarans')
                ->cascadeOnDelete();

            $table->foreignId('pembayaran_tagihan_id')
                ->nullable()
                ->constrained('pembayaran_tagihans')
                ->nullOnDelete();

            $table->string('inacbg', 50)->index('inacbg_grouping_kode_idx');
            $table->string('regional', 10);

            // 1, 2, atau 3 (kelas 1 / 2 / vip).
            $table->unsignedTinyInteger('kelas_rawat');

            // 1 = rawat inap, 2 = rawat jalan.
            $table->unsignedTinyInteger('jenis_pelayanan');

            // Tarif katalog efektif untuk kombinasi.
            $table->decimal('tarif_inacbg', 14, 2);

            // Total seluruh komponen tagihan saat grouping.
            $table->decimal('total_tagihan', 14, 2);

            // Jika pasien tanggung (total - tarif), min 0.
            $table->decimal('sisa_pasien', 14, 2)->default(0);

            // Rincian komponen saat grouping, keperawatan audit.
            $table->json('komponen');

            // draf | selesai
            $table->string('status', 20)->default('draf');

            $table->unsignedBigInteger('grouping_oleh')->nullable();

            $table->timestamps();

            $table->unique(
                ['pendaftaran_id', 'inacbg', 'kelas_rawat', 'jenis_pelayanan'],
                'inacbg_grouping_idempoten_uq'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inacbg_groupings');
    }
};
