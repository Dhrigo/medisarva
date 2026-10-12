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
        // Daftar tabel yang akan ditambahkan field user_input
        $tables = [
            // Tabel Pelayanan (SOAP, SO, dll) - Parent & Detail
            'pelayanan_soap_dokters',
            'pelayanan_soap_dokter_diets',
            'pelayanan_soap_dokter_icds',
            'pelayanan_soap_dokter_obats',
            'pelayanan_soap_dokter_tindakans',
            'pelayanan_soap_bidans',
            'pelayanan_soap_bidan_diets',
            'pelayanan_soap_bidan_icds',
            'pelayanan_soap_bidan_obats',
            'pelayanan_soap_bidan_tindakans',
            'pelayanan_soap_konfirmasi',
            'pelayanan_soap_konfirmasi_files',
            'pelayanan_so_perawats',
            'pelayanan_permintaans',
            'pelayanan_permintaans_files',
            'pelayanan_rujukans',
            'pelayanans',

            // Tabel Pendaftaran
            'pendaftarans',
            'pasiens',
            'pasien_histories',

            // Tabel High Priority (Transaksional)
            'kasirs',
            'kasir_details',
            'apoteks',
            'apotek_prebayars',
            'rujukans',
            'daftar_barang',
            'data_barang_keluar',
            'daftar_harga_juals',
            'daftar_harga_jual_kliniks',

            // Tabel Gudang/Stok
            'pengeluaran_barang',
            'pengeluaran_barang_items',
            'permintaan_barangs',
            'permintaan_barang_details',
            'permintaan_barang_konfirmasi',
            'stok_barangs',
            'stok_inventaris',
            'stok_inventaris_klinik',
            'stok_obat_klinik',
            'stok_penyesuaians',
        ];

        foreach ($tables as $tableName) {
            if (Schema::hasTable($tableName)) {
                Schema::table($tableName, function (Blueprint $table) {
                    // Tambahkan kolom user_input (nama user) setelah kolom id
                    $table->string('user_input')->nullable()->after('id');
                });
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $tables = [
            // Tabel Pelayanan (SOAP, SO, dll) - Parent & Detail
            'pelayanan_soap_dokters',
            'pelayanan_soap_dokter_diets',
            'pelayanan_soap_dokter_icds',
            'pelayanan_soap_dokter_obats',
            'pelayanan_soap_dokter_tindakans',
            'pelayanan_soap_bidans',
            'pelayanan_soap_bidan_diets',
            'pelayanan_soap_bidan_icds',
            'pelayanan_soap_bidan_obats',
            'pelayanan_soap_bidan_tindakans',
            'pelayanan_soap_konfirmasi',
            'pelayanan_soap_konfirmasi_files',
            'pelayanan_so_perawats',
            'pelayanan_permintaans',
            'pelayanan_permintaans_files',
            'pelayanan_rujukans',
            'pelayanans',

            // Tabel Pendaftaran
            'pendaftarans',
            'pasiens',
            'pasien_histories',

            // Tabel High Priority (Transaksional)
            'kasirs',
            'kasir_details',
            'apoteks',
            'apotek_prebayars',
            'rujukans',
            'daftar_barang',
            'data_barang_keluar',
            'daftar_harga_juals',
            'daftar_harga_jual_kliniks',

            // Tabel Gudang/Stok
            'pengeluaran_barang',
            'pengeluaran_barang_items',
            'permintaan_barangs',
            'permintaan_barang_details',
            'permintaan_barang_konfirmasi',
            'stok_barangs',
            'stok_inventaris',
            'stok_inventaris_klinik',
            'stok_obat_klinik',
            'stok_penyesuaians',
        ];

        foreach ($tables as $tableName) {
            if (Schema::hasTable($tableName)) {
                Schema::table($tableName, function (Blueprint $table) {
                    // Drop column
                    $table->dropColumn('user_input');
                });
            }
        }
    }
};
