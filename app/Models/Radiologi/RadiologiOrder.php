<?php

namespace App\Models\Radiologi;

use App\Enums\Radiologi\PrioritasRadiologi;
use App\Enums\Radiologi\StatusOrderRadiologi;
use App\Models\Module\Pasien\Pasien;
use App\Models\Module\Pemdaftaran\Pendaftaran;
use App\Models\Module\SDM\Dokter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Header order radiologi.
 */
class RadiologiOrder extends Model
{
    protected $table = 'radiologi_orders';

    protected $fillable = [
        'episode_type',
        'episode_id',
        'pasien_id',
        'pendaftaran_id',
        'dokter_id',
        'modality',
        'prioritas',
        'tanggal',
        'target_baca',
        'status',
        'hamil',
        'berat_badan_kg',
        'catatan',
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
            'prioritas' => PrioritasRadiologi::class,
            'status' => StatusOrderRadiologi::class,
            'tanggal' => 'datetime',
            'target_baca' => 'datetime',
            'hamil' => 'boolean',
            'berat_badan_kg' => 'integer',
            'diverifikasi_pada' => 'datetime',
        ];
    }

    /**
     * @return HasMany<RadiologiOrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(RadiologiOrderItem::class, 'radiologi_order_id');
    }

    /**
     * @return HasMany<RadiologiHasil, $this>
     */
    public function hasils(): HasMany
    {
        return $this->hasMany(RadiologiHasil::class, 'radiologi_order_id');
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
     * Order yang terlampaui batas baca menurut prioritasnya.
     *
     * Dipakai papan pemantau antrean agar order darurat yang tertahan terlihat.
     */
    public function scopeTerlambat(Builder $query): Builder
    {
        return $query->where('status', StatusOrderRadiologi::Diverifikasi)
            ->whereNotNull('target_baca')
            ->where('target_baca', '<', now());
    }

    public function episodeRef(): string
    {
        return $this->episode_type.':'.$this->episode_id;
    }

    /**
     * Apakah pemeriksaan aman dilakukan pada kondisi pasien ini.
     *
     * Kehamilan tidak memblokir pemeriksaan secara mutlak, tetapi apapun
     * pemilihannya wajib diketahuinya radiolog. Bila belum ditentukan,
     * pemeriksaan dianggap belum aman diputuskan.
     */
    public function statusKehamilanDiketahui(): bool
    {
        return $this->hamil !== null;
    }
}
