<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Helper to safely add index
        $addIndex = function($table, $columns, $name = null) {
            $name = $name ?: $table . '_' . implode('_', (array)$columns) . '_index';
            
            // Check if index exists
            $indexes = DB::select("SHOW INDEX FROM $table");
            foreach ($indexes as $index) {
                if ($index->Key_name === $name) return;
            }
            
            Schema::table($table, function (Blueprint $table) use ($columns, $name) {
                $table->index($columns, $name);
            });
        };

        // Tables to optimize
        $tables = [
            'pelayanan_soap_dokter_tindakans' => ['no_rawat', 'nomor_rm', 'status_kasir', 'jenis_pelaksana'],
            'pelayanan_soap_dokters' => ['no_rawat', 'nomor_rm', 'status_apotek'],
            'pelayanan_soap_dokter_obats' => ['no_rawat', 'nomor_rm'],
            'pelayanan_statuses' => ['nomor_register', 'status_perawat', 'status_dokter', 'status_bidan'],
            'pelayanans' => ['nomor_register', 'nomor_rm', 'tanggal_kujungan', 'dokter_id'],
            'pelayanan_so_perawats' => ['no_rawat', 'nomor_rm']
        ];

        foreach ($tables as $table => $columns) {
            if (!Schema::hasTable($table)) continue;
            foreach ($columns as $column) {
                try {
                    $addIndex($table, $column);
                } catch (\Exception $e) {
                    // Index might already exist with different name, ignore
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Not implemented to avoid accidental loss of pre-existing indexes
    }
};
