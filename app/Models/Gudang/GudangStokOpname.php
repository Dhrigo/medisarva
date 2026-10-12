<?php

namespace App\Models\Gudang;

use App\Enums\Gudang\StatusOpname;
use Illuminate\Database\Eloquent\Model;

/**
 * Satu kegiatan stok opname pada satu ruang.
 */
class GudangStokOpname extends Model
{
    protected $table = 'gudang_stok_opnames';

    protected $fillable = [
        'ruang',
        'tanggal',
        'status',
        'catatan',
        'oleh',
        'final_oleh',
        'final_pada',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => StatusOpname::class,
            'tanggal' => 'date',
            'final_pada' => 'datetime',
        ];
    }
}
