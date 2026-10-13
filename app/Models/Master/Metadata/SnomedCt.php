<?php

namespace App\Models\Master\Metadata;

use Illuminate\Database\Eloquent\Model;

class SnomedCt extends Model
{
    protected $table = 'master_snomed_cts';

    protected $fillable = ['kode', 'deskripsi', 'aktif'];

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
