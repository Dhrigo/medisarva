<?php

namespace App\Models\Apotek;

use App\Enums\Apotek\StatusResep;
use App\Models\Module\Pasien\Pasien;
use App\Models\Module\Pemdaftaran\Pendaftaran;
use App\Models\Module\SDM\Dokter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Header resep pada satu episode pelayanan.
 */
class Resep extends Model
{
    protected $table = 'apotek_reseps';

    protected $fillable = [
        'episode_type',
        'episode_id',
        'pasien_id',
        'pendaftaran_id',
        'dokter_id',
        'tanggal',
        'formularium',
        'status',
        'dibuat_oleh',
        'diverifikasi_oleh',
        'diverifikasi_pada',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'datetime',
            'formularium' => 'integer',
            'status' => StatusResep::class,
            'diverifikasi_pada' => 'datetime',
        ];
    }

    /**
     * @return HasMany<ResepItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(ResepItem::class, 'apotek_resep_id');
    }

    /**
     * @return BelongsTo<Pasien, $this>
     */
    public function pasien(): BelongsTo
    {
        return $this->belongsTo(Pasien::class, 'pasien_id');
    }

    /**
     * @return BelongsTo<Pendaftaran, $this>
     */
    public function pendaftaran(): BelongsTo
    {
        return $this->belongsTo(Pendaftaran::class, 'pendaftaran_id');
    }

    /**
     * @return BelongsTo<Dokter, $this>
     */
    public function dokter(): BelongsTo
    {
        return $this->belongsTo(Dokter::class, 'dokter_id');
    }

    /**
     * Pengenal episode yang dipakai audit bypass.
     */
    public function episodeRef(): string
    {
        return $this->episode_type.':'.$this->episode_id;
    }
}
