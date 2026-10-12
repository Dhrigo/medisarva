<?php

namespace App\Models\Bridging;

use Illuminate\Database\Eloquent\Model;

/**
 * Satu percobaan bridging keluar.
 *
 * Audit ini bukan opsi: SIMGOS membiarkan writeLog default false sehingga klaim
 * berangkat tanpa jejak. Apps Klinik selalu menulis, karena sengketa klaim
 * membutuhkan bukti request dan respons asli.
 */
class BridgingLog extends Model
{
    protected $table = 'bridging_logs';

    protected $fillable = [
        'sistem',
        'endpoint',
        'metode',
        'headers',
        'request',
        'response',
        'kode_http',
        'durasi_ms',
        'ip_asal',
        'user_input',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'headers' => 'array',
            'request' => 'array',
            'response' => 'array',
            'kode_http' => 'integer',
            'durasi_ms' => 'integer',
        ];
    }
}
