<?php

namespace App\Models\Apotek;

use Illuminate\Database\Eloquent\Model;

/**
 * Satu perubahan stok pada ledger apotek.
 *
 * Baris ledger bersifat immutable: perubahan data stok harus toujours
 * menambah baris baru, bukan mengubah baris lama. Dengan begitu saldo dapat
 * dihitung ulang dari awal dan setiap selisih dapat ditelusuri.
 */
class StokMutasi extends Model
{
    protected $table = 'apotek_stok_mutasi';

    protected $fillable = [
        'kode_obat',
        'batch',
        'expired',
        'tipe',
        'qty',
        'satuan',
        'qty_sebelum',
        'qty_sesudah',
        'referensi_tipe',
        'referensi_id',
        'referensi_ref',
        'catatan',
        'user_input',
        'dibalik_oleh',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'qty' => 'float',
            'qty_sebelum' => 'float',
            'qty_sesudah' => 'float',
            'dibalik_oleh' => 'integer',
        ];
    }

    /**
     * Cegah perubahan diam-diam pada ledger.
     *
     * Satu-satunya pengecualian adalah penanda `dibalik_oleh`, yang hanya boleh
     * diisi satu kali dari kosong. Kolom lalu adalah penunjuk ke baris
     * pembalikan, bukan data stok, sehingga mengubahnya bukan memalsukan saldo.
     */
    protected static function booted(): void
    {
        static::updating(function (self $mutasi): void {
            $berubah = array_keys($mutasi->getDirty());

            if ($berubah === ['dibalik_oleh']
                && $mutasi->getOriginal('dibalik_oleh') === null
                && $mutasi->dibalik_oleh !== null
            ) {
                return;
            }

            throw new \LogicException('Baris ledger stok tidak boleh diubah. Tambahkan baris baru sebagai koreksi.');
        });
    }
}
