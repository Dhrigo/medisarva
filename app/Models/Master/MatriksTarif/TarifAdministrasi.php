<?php

namespace App\Models\Master\MatriksTarif;

use Illuminate\Database\Eloquent\Model;

/**
 * Tarif administrasi tetap per kategori layanan.
 *
 * Satu kategori satu tarif; nomor_sk dan tanggal_sk menjadi dasar kepatuhan
 * harga reguler.
 */
class TarifAdministrasi extends Model
{
    protected $table = 'master_tarif_administrasis';

    protected $fillable = [
        'kategori',
        'tarif',
        'nomor_sk',
        'tanggal_sk',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tarif' => 'float',
            'tanggal_sk' => 'date',
        ];
    }
}
