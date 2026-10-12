<?php

namespace App\Models\Lis;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Satu vendor LIS yang tersambung ke sistem.
 *
 * Tiga vendor dianalisis dari node-58: Winacom, Novanet (Bioconnect), Vanslab.
 * Semuanya disimpan di tabel, bukan hardcode, sehingga tukar vendor tidak
 * memerlukan ledakan kode.
 */
class VendorLis extends Model
{
    protected $table = 'lis_vendors';

    protected $fillable = [
        'nama',
        'kode_scheduler',
        'aktif',
        'host',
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
     * @return HasMany<HasilMasuk, $this>
     */
    public function hasilMasuk(): HasMany
    {
        return $this->hasMany(HasilMasuk::class, 'lis_vendor_id');
    }
}
