<?php

namespace App\Models\Master\Paket;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Paket layanan: bundel tindakan/farmasi/akomodasi/alat dengan total
 * yang dihitung ulang server dari rincian detilnya.
 */
class Paket extends Model
{
    protected $table = 'master_pakets';

    protected $fillable = [
        'nama',
        'deskripsi',
        'total',
        'aktif',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total' => 'float',
            'aktif' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Detil, $this>
     */
    public function detils(): HasMany
    {
        return $this->hasMany(Detil::class, 'paket_id');
    }

    /**
     * @return HasMany<Distribusi, $this>
     */
    public function distribusis(): HasMany
    {
        return $this->hasMany(Distribusi::class, 'paket_id');
    }
}
