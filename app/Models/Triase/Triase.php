<?php

namespace App\Models\Triase;

use App\Models\Module\Pasien\Pasien;
use App\Models\Module\Pemdaftaran\Pendaftaran;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Catatan triase IGD beserta skornya.
 *
 * Skor GCS dan tingkat triase dihitung server saat penyimpanan, bukan diisi
 * manual seperti pada SIMGOS.
 */
class Triase extends Model
{
    protected $table = 'triases';

    protected $fillable = [
        'pendaftaran_id',
        'pasien_id',
        'gcs_mata',
        'gcs_verbal',
        'gcs_motorik',
        'gcs',
        'kesadaran',
        'sistolik',
        'diastolik',
        'frek_nafas',
        'frek_nadi',
        'suhu',
        'saturasi',
        'skala_nyeri',
        'tingkat',
        'alasan_tingkat',
        'final',
        'dibuat_oleh',
        'final_oleh',
        'final_pada',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'gcs_mata' => 'integer',
            'gcs_verbal' => 'integer',
            'gcs_motorik' => 'integer',
            'gcs' => 'integer',
            'sistolik' => 'integer',
            'diastolik' => 'integer',
            'frek_nafas' => 'integer',
            'frek_nadi' => 'integer',
            'suhu' => 'float',
            'saturasi' => 'integer',
            'skala_nyeri' => 'integer',
            'final' => 'boolean',
            'final_pada' => 'datetime',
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
     * Tanda vital dalam bentuk array untuk penilai.
     *
     * @return array{sistolik?: ?int, frek_nafas?: ?int, frek_nadi?: ?int, saturasi?: ?int}
     */
    public function tandaVital(): array
    {
        return [
            'sistolik' => $this->sistolik,
            'frek_nafas' => $this->frek_nafas,
            'frek_nadi' => $this->frek_nadi,
            'saturasi' => $this->saturasi,
        ];
    }
}
