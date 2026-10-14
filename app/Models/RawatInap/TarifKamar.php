<?php

namespace App\Models\RawatInap;

use Database\Factories\RawatInap\TarifKamarFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Tarif kamar per hari per pasangan ruang dan kelas.
 */
class TarifKamar extends Model
{
    /** @use HasFactory<TarifKamarFactory> */
    use HasFactory;

    protected $table = 'tarif_kamars';

    protected $fillable = [
        'kode_kamar',
        'nama_ruang',
        'kelas',
        'tarif_per_hari',
        'aktif',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tarif_per_hari' => 'decimal:2',
            'aktif' => 'boolean',
        ];
    }

    protected static function newFactory(): TarifKamarFactory
    {
        return TarifKamarFactory::new();
    }
}
