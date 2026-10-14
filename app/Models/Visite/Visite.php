<?php

namespace App\Models\Visite;

use App\Models\Module\Pasien\Pasien;
use App\Models\Module\SDM\Dokter;
use Database\Factories\Visite\VisiteFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Kunjungan visite dokter ke pasien.
 */
class Visite extends Model
{
    /** @use HasFactory<VisiteFactory> */
    use HasFactory;

    protected $table = 'visites';

    protected $fillable = [
        'pendaftaran_id',
        'pasien_id',
        'dokter_id',
        'tanggal',
        'jam',
        'catatan',
        'status',
        'dibuat_oleh',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Dokter, $this>
     */
    public function dokter(): BelongsTo
    {
        return $this->belongsTo(Dokter::class, 'dokter_id');
    }

    /**
     * @return BelongsTo<Pasien, $this>
     */
    public function pasien(): BelongsTo
    {
        return $this->belongsTo(Pasien::class, 'pasien_id');
    }
}
