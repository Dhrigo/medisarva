<?php

namespace App\Models\Pelayanan;

use App\Models\Module\Pemdaftaran\Pendaftaran;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Skala penilaian satu-tabel (MDI).
 *
 * Skor TIDAK diterima dari klien; service menghitung dari komponen
 * menurut aturan skala.
 */
class Penilaian extends Model
{
    protected $table = 'pelayanan_penilaians';

    protected $fillable = [
        'pendaftaran_id',
        'jenis_skala',
        'komponen',
        'skor',
        'kesimpulan',
        'dibuat_oleh',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'komponen' => 'array',
            'skor' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Pendaftaran, $this>
     */
    public function pendaftaran(): BelongsTo
    {
        return $this->belongsTo(Pendaftaran::class);
    }
}
