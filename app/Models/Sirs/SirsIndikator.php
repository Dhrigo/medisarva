<?php

namespace App\Models\Sirs;

use Database\Factories\Sirs\SirsIndikatorFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Indikator hunian harian (BOR, ALOS, TOI, BTO) dari tempat tidur ranap.
 */
class SirsIndikator extends Model
{
    /** @use HasFactory<SirsIndikatorFactory> */
    use HasFactory;

    protected $table = 'sirs_indikators';

    protected $fillable = [
        'tanggal',
        'total_bed',
        'terisi',
        'masuk',
        'keluar',
        'mati',
        'bor',
        'alos',
        'toi',
        'bto',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'total_bed' => 'integer',
            'terisi' => 'integer',
            'masuk' => 'integer',
            'keluar' => 'integer',
            'mati' => 'integer',
            'bor' => 'float',
            'alos' => 'float',
            'toi' => 'float',
            'bto' => 'float',
        ];
    }

    protected static function newFactory(): SirsIndikatorFactory
    {
        return SirsIndikatorFactory::new();
    }
}
