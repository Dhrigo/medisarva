<?php

namespace App\Models\Gudang;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Master barang gudang.
 *
 * Sengaja tidak menyimpan kolom stok: stok milik lokasi, bukan milik master.
 * SIMGOS membiarkan `barang.STOK` di master sehingga memicu duplikasi data.
 */
class GudangBarang extends Model
{
    protected $table = 'gudang_barangs';

    protected $fillable = [
        'kode',
        'nama',
        'kategori',
        'satuan',
        'formularium',
        'klaim_terpisah',
        'jenis_penggunaan',
        'harga_beli_terkini',
        'aktif',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'formularium' => 'integer',
            'klaim_terpisah' => 'boolean',
            'harga_beli_terkini' => 'float',
            'aktif' => 'boolean',
        ];
    }

    /**
     * @return HasMany<GudangStok, $this>
     */
    public function stoks(): HasMany
    {
        return $this->hasMany(GudangStok::class, 'gudang_barang_id');
    }
}
