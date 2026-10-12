<?php

namespace App\Models\Lab;

use App\Enums\Lab\BenderaNilai;
use App\Enums\StatusHasilLab;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LabHasil extends Model
{
    protected $table = 'lab_hasils';

    protected $fillable = [
        'lab_order_item_id',
        'lab_order_id',
        'lab_parameter_id',
        'nilai',
        'nilai_numerik',
        'satuan',
        'bendera',
        'catatan',
        'tanggal_hasil',
        'dimasukan_oleh',
        'status',
        'diverifikasi_oleh',
        'tanggal_verifikasi',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'bendera' => BenderaNilai::class,
            'status' => StatusHasilLab::class,
            'nilai_numerik' => 'decimal:4',
            'tanggal_hasil' => 'datetime',
            'tanggal_verifikasi' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<LabParameter, $this>
     */
    public function parameter(): BelongsTo
    {
        return $this->belongsTo(LabParameter::class, 'lab_parameter_id');
    }

    /**
     * @return BelongsTo<LabOrder, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(LabOrder::class, 'lab_order_id');
    }

    /**
     * @return BelongsTo<LabOrderItem, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(LabOrderItem::class, 'lab_order_item_id');
    }

    /**
     * Apakah hasil ini berada pada ambang kritis.
     */
    public function kritis(): bool
    {
        return $this->bendera->kritis();
    }

    /**
     * Apakah hasil boleh dibaca pasien.
     */
    public function bolehDibaca(): bool
    {
        return $this->status->bolehDibaca();
    }
}
