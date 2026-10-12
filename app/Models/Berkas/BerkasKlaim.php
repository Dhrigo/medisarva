<?php

namespace App\Models\Berkas;

use Illuminate\Database\Eloquent\Model;

/**
 * Berkas klaim JKN satu periode (bulan + jenis pelayanan).
 */
class BerkasKlaim extends Model
{
    public const STATUS_TERBUKA = 'terbuka';

    public const STATUS_DIKIRIM = 'dikirim';

    public const STATUS_DITERIMA = 'diterima';

    protected $table = 'berkas_klaims';

    protected $fillable = [
        'tahun',
        'bulan',
        'jenis_pelayanan',
        'status',
        'jumlah_sep',
        'kelengkapan',
        'dikirim_oleh',
        'dikirim_pada',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'bulan' => 'integer',
            'jenis_pelayanan' => 'integer',
            'jumlah_sep' => 'integer',
            'kelengkapan' => 'array',
            'dikirim_pada' => 'datetime',
        ];
    }
}
