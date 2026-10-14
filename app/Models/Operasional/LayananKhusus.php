<?php

namespace App\Models\Operasional;

use Database\Factories\Operasional\LayananKhususFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Ruang layanan khusus (ICU/HCU/NICU/HD) beserta kapasitasnya.
 */
class LayananKhusus extends Model
{
    /** @use HasFactory<LayananKhususFactory> */
    use HasFactory;

    protected $table = 'layanan_khususes';

    protected $fillable = [
        'jenis',
        'nama_ruang',
        'kapasitas',
        'terisi',
        'aktif',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kapasitas' => 'integer',
            'terisi' => 'integer',
            'aktif' => 'boolean',
        ];
    }

    protected static function newFactory(): LayananKhususFactory
    {
        return LayananKhususFactory::new();
    }
}
