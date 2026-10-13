<?php

namespace App\Models\Master\Metadata;

use Illuminate\Database\Eloquent\Model;

class PpnPenjualan extends Model
{
    protected $table = 'master_ppn_penjualans';

    protected $fillable = ['persen', 'berlaku_mulai', 'aktif'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'persen' => 'float',
            'berlaku_mulai' => 'date',
            'aktif' => 'boolean',
        ];
    }
}
