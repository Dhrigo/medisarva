<?php

namespace App\Models\Depo;

use Database\Factories\Depo\DepoFarmasiFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Depo farmasi dengan stoknya sendiri.
 */
class DepoFarmasi extends Model
{
    /** @use HasFactory<DepoFarmasiFactory> */
    use HasFactory;

    protected $table = 'depo_farmasis';

    protected $fillable = [
        'kode',
        'nama',
        'ruang',
        'aktif',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
        ];
    }

    /**
     * @return HasMany<DepoStok, $this>
     */
    public function stoks(): HasMany
    {
        return $this->hasMany(DepoStok::class, 'depo_id');
    }
}
