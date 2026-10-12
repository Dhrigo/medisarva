<?php

namespace App\Models\Kemkes;

use Illuminate\Database\Eloquent\Model;

/**
 * Antrean pelaporan ke layanan Kemenkes (SIRS, SIRANAP, SITB, SISRUTE,
 * RSOnline).
 */
class KemkesLaporanAntrean extends Model
{
    public const SIRS = 'sirs';

    public const SIRANAP = 'siranap';

    public const SITB = 'sitb';

    public const SISRUTE = 'sisrute';

    public const RSONLINE = 'rsonline';

    public const STATUS_MENUNGGU = 'menunggu';

    public const STATUS_TERKIRIM = 'terkirim';

    public const STATUS_GAGAL_PERMANEN = 'gagal_permanen';

    protected $table = 'kemkes_laporan_antreans';

    protected $fillable = [
        'sistem',
        'jenis',
        'periode_awal',
        'periode_akhir',
        'payload',
        'respons',
        'status_request',
        'kode_http',
        'kirim_pada',
        'percobaan',
        'buat_oleh',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'respons' => 'array',
            'periode_awal' => 'date',
            'periode_akhir' => 'date',
            'kirim_pada' => 'datetime',
            'percobaan' => 'integer',
        ];
    }
}
