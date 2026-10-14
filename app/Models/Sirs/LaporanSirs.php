<?php

namespace App\Models\Sirs;

use Database\Factories\Sirs\LaporanSirsFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Antrean penyusunan laporan SIRS (RL1-RL5) per periode bulanan.
 */
class LaporanSirs extends Model
{
    /** @use HasFactory<LaporanSirsFactory> */
    use HasFactory;

    protected $table = 'laporan_sirs';

    protected $fillable = [
        'jenis',
        'periode',
        'payload',
        'status',
        'response',
        'dibuat_oleh',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payload' => 'array',
        ];
    }

    protected static function newFactory(): LaporanSirsFactory
    {
        return LaporanSirsFactory::new();
    }
}
