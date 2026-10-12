<?php

namespace App\Models\Lab;

use App\Enums\StatusOrderLab;
use App\Models\Module\Pasien\Pasien;
use App\Models\Module\Pemdaftaran\Pendaftaran;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LabOrder extends Model
{
    protected $table = 'lab_orders';

    protected $fillable = [
        'nomor',
        'pendaftaran_id',
        'pasien_id',
        'dokter_id',
        'tanggal',
        'cito',
        'icd10',
        'catatan',
        'status',
        'dibuat_oleh',
        'diperbarui_oleh',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => StatusOrderLab::class,
            'tanggal' => 'datetime',
            'cito' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Pendaftaran, $this>
     */
    public function pendaftaran(): BelongsTo
    {
        return $this->belongsTo(Pendaftaran::class, 'pendaftaran_id');
    }

    /**
     * @return BelongsTo<Pasien, $this>
     */
    public function pasien(): BelongsTo
    {
        return $this->belongsTo(Pasien::class, 'pasien_id');
    }

    /**
     * @return HasMany<LabOrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(LabOrderItem::class, 'lab_order_id');
    }

    /**
     * @return HasMany<LabHasil, $this>
     */
    public function hasil(): HasMany
    {
        return $this->hasMany(LabHasil::class, 'lab_order_id');
    }

    /**
     * Apakah seluruh item pada order ini sudah selesai.
     */
    public function itemSelesai(): bool
    {
        return $this->items->isNotEmpty()
            && $this->items->every(static fn (LabOrderItem $item): bool => $item->status === 'selesai');
    }
}
