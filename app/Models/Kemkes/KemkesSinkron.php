<?php

namespace App\Models\Kemkes;

use Illuminate\Database\Eloquent\Model;

/**
 * Antrean sinkronisasi satu resource FHIR R4 ke Satu Sehat.
 *
 * Meniru mekanisme `refId` + `statusRequest` pada kemkes-ihs SIMGOS dengan
 * status yang lebih jelas dan satu tabel generik untuk seluruh resource.
 */
class KemkesSinkron extends Model
{
    public const STATUS_MENUNGGU = 'menunggu';

    public const STATUS_SELESAI = 'selesai';

    public const STATUS_GAGAL_PERMANEN = 'gagal_permanen';

    protected $table = 'kemkes_sinkrons';

    protected $fillable = [
        'resource',
        'kunci_lokal',
        'ref_id',
        'status_request',
        'payload',
        'respons',
        'kode_http',
        'kirim_pada',
        'percobaan',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'respons' => 'array',
            'kirim_pada' => 'datetime',
            'percobaan' => 'integer',
        ];
    }
}
