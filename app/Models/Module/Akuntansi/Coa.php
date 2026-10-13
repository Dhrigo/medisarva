<?php

namespace App\Models\Module\Akuntansi;

use Illuminate\Database\Eloquent\Model;

/**
 * Bagan akun (Chart of Accounts) modul akuntansi.
 */
class Coa extends Model
{
    protected $table = 'akun_coas';

    protected $fillable = [
        'kode',
        'nama',
        'jenis',
        'saldo_awal',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'saldo_awal' => 'decimal:2',
            'aktif' => 'boolean',
        ];
    }
}
