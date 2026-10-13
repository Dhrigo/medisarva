<?php

namespace App\Models\Master\Resep;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Aturan frekuensi pemberian resep (mis. `3x1/hari`).
 *
 * Tipe frekuensi mengikuti SIMKES: harian, sepekan, intermiten, dan
 * kondisional. interval_jam hanya dipakai bila aturan berpedoman jam
 * (misalnya 3x1/hari berarti tiap 8 jam).
 */
class FrekuensiAturanResep extends Model
{
    protected $table = 'master_frekuensi_aturan_reseps';

    protected $fillable = ['nama', 'tipe', 'interval_jam', 'kategori_id'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'interval_jam' => 'integer',
        ];
    }

    /**
     * Kategori frekuensi milik aturan ini.
     *
     * FK kategori_id bersifat nullable; saat kategori dihapus, nilai
     * menjadi null (nullOnDelete) sebagaimana diatur di migrasi.
     */
    public function kategori(): BelongsTo
    {
        return $this->belongsTo(FrekuensiAturanResepKategori::class, 'kategori_id');
    }
}
