<?php

namespace App\Models\Prog;

use Database\Factories\Prog\KeslingPemeriksaanFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Pemeriksaan kesehatan lingkungan: air, jamban, limbah, vektor.
 */
class KeslingPemeriksaan extends Model
{
    /** @use HasFactory<KeslingPemeriksaanFactory> */
    use HasFactory;

    protected $table = 'kesling_pemeriksaans';

    protected $fillable = [
        'jenis',
        'lokasi',
        'tanggal',
        'hasil',
        'tindak_lanjut',
        'petugas',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
        ];
    }

    protected static function newFactory(): KeslingPemeriksaanFactory
    {
        return KeslingPemeriksaanFactory::new();
    }
}
