<?php

namespace App\Models\Pelayanan;

use App\Enums\JenisSurat;
use App\Models\Module\Pemdaftaran\Pendaftaran;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Surat medis (MDI: satu tabel untuk semua jenis surat).
 */
class Surat extends Model
{
    protected $table = 'surats';

    protected $fillable = [
        'nomor',
        'pendaftaran_id',
        'jenis',
        'tanggal',
        'detail',
        'petugas',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jenis' => JenisSurat::class,
            'tanggal' => 'datetime',
            'detail' => 'array',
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
