<?php

namespace App\Models\Bridging;

use Illuminate\Database\Eloquent\Model;

/**
 * Satu hasil pemeriksaan konektivitas sebuah sistem bridging.
 *
 * Ditulis oleh PemantauKesehatan (perintah bridging:cek-kesehatan, per jam).
 * Status: terhubung | terputus | belum_dikonfigurasi. Kode HTTP berapa pun
 * (termasuk 401/404) berarti host menjawab → terhubung; hanya galat jaringan
 * (timeout/DNS/tolak sambungan) yang berarti terputus.
 */
class KesehatanBridging extends Model
{
    protected $table = 'bridging_kesehatans';

    protected $fillable = [
        'sistem',
        'endpoint',
        'status',
        'kode_http',
        'latency_ms',
        'pesan',
        'diperiksa_pada',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kode_http' => 'integer',
            'latency_ms' => 'integer',
            'diperiksa_pada' => 'datetime',
        ];
    }
}
