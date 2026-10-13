<?php

namespace App\Models\Master\MatriksTarif;

use Illuminate\Database\Eloquent\Model;

/**
 * Tarif oksigen medis per jenis alat.
 *
 * tarif_per_jam wajib; tarif_per_hari opsional untuk tarif paket harian.
 * nomor_sk dan tanggal_sk menjadi dasar kepatuhan harga reguler.
 */
class TarifO2 extends Model
{
    protected $table = 'master_tarif_o2s';

    protected $fillable = [
        'jenis',
        'tarif_per_jam',
        'tarif_per_hari',
        'nomor_sk',
        'tanggal_sk',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tarif_per_jam' => 'float',
            'tarif_per_hari' => 'float',
            'tanggal_sk' => 'date',
        ];
    }
}
