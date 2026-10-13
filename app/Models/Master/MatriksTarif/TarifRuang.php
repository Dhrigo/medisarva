<?php

namespace App\Models\Master\MatriksTarif;

use Illuminate\Database\Eloquent\Model;

/**
 * Tarif sewa ruangan per hari untuk satu kelas rawat.
 *
 * kelas_rawat null berarti tarif berlaku untuk semua kelas; nomor_sk dan
 * tanggal_sk menjadi dasar kepatuhan harga reguler.
 */
class TarifRuang extends Model
{
    protected $table = 'master_tarif_ruangs';

    protected $fillable = [
        'ruangan',
        'kelas_rawat',
        'tarif_hari',
        'nomor_sk',
        'tanggal_sk',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kelas_rawat' => 'integer',
            'tarif_hari' => 'float',
            'tanggal_sk' => 'date',
        ];
    }
}
