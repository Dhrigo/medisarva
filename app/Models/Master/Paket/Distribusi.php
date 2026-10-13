<?php

namespace App\Models\Master\Paket;

use Illuminate\Database\Eloquent\Model;

/**
 * Pembagian tarif paket ke kategori pembagi (prosedur bedah, obat,
 * kamar, dsb.) dengan akumulasi maksimum 100 persen.
 */
class Distribusi extends Model
{
    protected $table = 'master_paket_distribusis';

    protected $fillable = [
        'paket_id',
        'jenis',
        'persen',
        'nomor_sk',
        'tanggal_sk',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'persen' => 'float',
            'tanggal_sk' => 'date',
        ];
    }
}
