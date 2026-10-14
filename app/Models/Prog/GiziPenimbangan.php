<?php

namespace App\Models\Prog;

use Database\Factories\Prog\GiziPenimbanganFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Penimbangan balita posyandu beserta status gizi hasil hitung layanan.
 */
class GiziPenimbangan extends Model
{
    /** @use HasFactory<GiziPenimbanganFactory> */
    use HasFactory;

    protected $table = 'gizi_penimbangans';

    protected $fillable = [
        'pasien_id',
        'tanggal',
        'umur_bulan',
        'jk',
        'bb',
        'tb',
        'status_bb_u',
        'status_tb_u',
        'status_bb_tb',
        'petugas',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'pasien_id' => 'integer',
            'tanggal' => 'date',
            'umur_bulan' => 'integer',
            'bb' => 'float',
            'tb' => 'float',
        ];
    }

    protected static function newFactory(): GiziPenimbanganFactory
    {
        return GiziPenimbanganFactory::new();
    }
}
