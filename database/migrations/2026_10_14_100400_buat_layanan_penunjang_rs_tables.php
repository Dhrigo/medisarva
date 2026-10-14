<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel penunjang rumah sakit: layanan khusus, CSSD, bank darah,
 * kamar jenazah, ambulance, dan laundry.
 *
 * Layanan khusus mencatat kapasitas ruang intensif (ICU/HCU/NICU/HD)
 * beserta keterisiannya. CSSD melacak alur paket instrumen dari kotor
 * sampai distribusi. Bank darah mencatat stok kantong per golongan dan
 * komponen. Jenazah mencatat penitipan sampai serah terima. Ambulance
 * mencatat armada dan tarif per km. Laundry mencatat arus linen kotor
 * dan bersih per tanggal.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('layanan_khususes', function (Blueprint $table) {
            $table->id();
            $table->string('jenis', 10);
            $table->string('nama_ruang', 100);
            $table->unsignedInteger('kapasitas')->default(0);
            $table->unsignedInteger('terisi')->default(0);
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->unique(['jenis', 'nama_ruang'], 'layanan_khusus_jenis_ruang_uq');
        });

        Schema::create('cssd_pakets', function (Blueprint $table) {
            $table->id();
            $table->string('nama_paket', 120);
            $table->string('jenis', 40)->nullable();
            $table->string('status', 20)->default('kotor');
            $table->date('tanggal_status')->nullable();
            $table->string('catatan')->nullable();
            $table->timestamps();

            $table->index('status');
        });

        Schema::create('bank_darahs', function (Blueprint $table) {
            $table->id();
            $table->string('golongan', 3);
            $table->string('rhesus', 2);
            $table->string('komponen', 40);
            $table->unsignedInteger('jumlah_kantong')->default(0);
            $table->date('kedaluwarsa')->nullable();
            $table->timestamps();
        });

        Schema::create('jenazahs', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 150);
            $table->string('no_rm', 20)->nullable();
            $table->dateTime('tanggal_masuk');
            $table->dateTime('tanggal_keluar')->nullable();
            $table->string('status', 20)->default('dititip');
            $table->string('penanggung_jawab', 150)->nullable();
            $table->timestamps();

            $table->index('status');
        });

        Schema::create('ambulances', function (Blueprint $table) {
            $table->id();
            $table->string('nopol', 15)->unique();
            $table->string('supir', 120)->nullable();
            $table->string('status', 20)->default('siaga');
            $table->decimal('tarif_per_km', 12, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('laundries', function (Blueprint $table) {
            $table->id();
            $table->string('jenis_linen', 80);
            $table->unsignedInteger('qty_kotor')->default(0);
            $table->unsignedInteger('qty_bersih')->default(0);
            $table->date('tanggal');
            $table->string('catatan')->nullable();
            $table->timestamps();

            $table->index('tanggal');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laundries');
        Schema::dropIfExists('ambulances');
        Schema::dropIfExists('jenazahs');
        Schema::dropIfExists('bank_darahs');
        Schema::dropIfExists('cssd_pakets');
        Schema::dropIfExists('layanan_khususes');
    }
};
