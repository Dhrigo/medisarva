<?php

namespace App\Models\Module\Aset;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Aset extends Model
{
    protected $table = 'akun_aset_inventaris';

    protected $fillable = [
        'nomor',
        'nama',
        'kategori',
        'harga_beli',
        'nomor_dokumen',
        'dipakai',
        'tanggal_terima',
        'umur_tahun',
        'lokasi',
        'kondisi',
    ];

    protected function casts(): array
    {
        return [
            'harga_beli' => 'decimal:2',
            'dipakai' => 'boolean',
            'tanggal_terima' => 'date',
            'umur_tahun' => 'integer',
        ];
    }

    public function pindahs(): HasMany
    {
        return $this->hasMany(AsetPindah::class, 'aset_id');
    }

    public function opnames(): HasMany
    {
        return $this->hasMany(AsetOpname::class, 'aset_id');
    }
}
