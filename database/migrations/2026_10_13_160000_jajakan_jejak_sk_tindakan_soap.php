<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jejak kepatuhan harga reguler (temuan #16) pada baris tindakan SOAP:
 * dari mana harga berasal (matriks SK / master / manual) beserta bukti SK.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['pelayanan_soap_dokter_tindakans', 'pelayanan_soap_bidan_tindakans'] as $tabel) {
            Schema::table($tabel, function (Blueprint $table) use ($tabel): void {
                if (! Schema::hasColumn($tabel, 'sumber_tarif')) {
                    $table->string('sumber_tarif', 20)->nullable()->after('harga');
                }

                if (! Schema::hasColumn($tabel, 'nomor_sk')) {
                    $table->string('nomor_sk', 100)->nullable()->after('sumber_tarif');
                }

                if (! Schema::hasColumn($tabel, 'tanggal_sk')) {
                    $table->date('tanggal_sk')->nullable()->after('nomor_sk');
                }
            });
        }
    }

    public function down(): void
    {
        foreach (['pelayanan_soap_dokter_tindakans', 'pelayanan_soap_bidan_tindakans'] as $tabel) {
            Schema::table($tabel, function (Blueprint $table): void {
                $table->dropColumn(['sumber_tarif', 'nomor_sk', 'tanggal_sk']);
            });
        }
    }
};
