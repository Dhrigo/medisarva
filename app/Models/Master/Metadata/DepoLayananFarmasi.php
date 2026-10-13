<?php

namespace App\Models\Master\Metadata;

use Illuminate\Database\Eloquent\Model;

class DepoLayananFarmasi extends Model
{
    protected $table = 'master_depo_layanan_farmasis';

    protected $fillable = ['nama', 'aktif'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
        ];
    }
}
