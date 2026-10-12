<?php

namespace App\Models\Pelayanan;

use App\Enums\TitikRekonsiliasi;
use App\Models\Module\Pemdaftaran\Pendaftaran;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Rekonsiliasi obat satu titik (admisi, discharge, atau transfer).
 */
class RekonsiliasiObat extends Model
{
    protected $table = 'pelayanan_rekonsiliasi_obats';

    protected $fillable = [
        'pendaftaran_id',
        'titik',
        'daftar',
        'catatan',
        'dibuat_oleh',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'titik' => TitikRekonsiliasi::class,
            'daftar' => 'array',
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
