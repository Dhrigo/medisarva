<?php

namespace App\Models\Operasional;

use Database\Factories\Operasional\CssdPaketFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Paket instrumen CSSD beserta status alurnya.
 */
class CssdPaket extends Model
{
    /** @use HasFactory<CssdPaketFactory> */
    use HasFactory;

    protected $table = 'cssd_pakets';

    protected $fillable = [
        'nama_paket',
        'jenis',
        'status',
        'tanggal_status',
        'catatan',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_status' => 'date',
        ];
    }

    protected static function newFactory(): CssdPaketFactory
    {
        return CssdPaketFactory::new();
    }
}
