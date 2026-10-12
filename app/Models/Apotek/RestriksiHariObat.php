<?php

namespace App\Models\Apotek;

use App\Enums\Apotek\PelanggaranKeselamatan;
use Illuminate\Database\Eloquent\Model;

/**
 * Aturan hari pelayanan untuk satu barang.
 *
 * Satu baris mewakili satu hari. Barang yang dilarang pada beberapa hari
 * memiliki beberapa baris.
 */
class RestriksiHariObat extends Model
{
    protected $table = 'apotek_restriksi_hari';

    protected $fillable = [
        'kode_barang',
        'hari',
        'catatan',
        'aktif',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'hari' => 'integer',
            'aktif' => 'boolean',
        ];
    }

    public function namaHari(): string
    {
        return PelanggaranKeselamatan::namaHari()[$this->hari] ?? "hari #{$this->hari}";
    }
}
