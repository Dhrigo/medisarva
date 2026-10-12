<?php

namespace App\Models\Lab;

use App\Enums\JenisKelamin;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LabRentangRujukan extends Model
{
    protected $table = 'lab_rentang_rujukans';

    protected $fillable = [
        'lab_parameter_id',
        'jenis_kelamin',
        'usia_min_bulan',
        'usia_max_bulan',
        'nilai_min',
        'nilai_max',
        'nilai_min_kritis',
        'nilai_max_kritis',
        'catatan',
        'aktif',
        'terverifikasi',
        'terverifikasi_oleh',
        'terverifikasi_pada',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jenis_kelamin' => JenisKelamin::class,
            'usia_min_bulan' => 'integer',
            'usia_max_bulan' => 'integer',
            'nilai_min' => 'decimal:4',
            'nilai_max' => 'decimal:4',
            'nilai_min_kritis' => 'decimal:4',
            'nilai_max_kritis' => 'decimal:4',
            'aktif' => 'boolean',
            'terverifikasi' => 'boolean',
            'terverifikasi_oleh' => 'integer',
            'terverifikasi_pada' => 'datetime',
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
     * Rentang ini berlaku untuk usia tertentu (dalam bulan).
     */
    public function berlakuUntukUsia(int $usiaBulan): bool
    {
        if ($this->usia_min_bulan !== null && $usiaBulan < $this->usia_min_bulan) {
            return false;
        }

        if ($this->usia_max_bulan !== null && $usiaBulan > $this->usia_max_bulan) {
            return false;
        }

        return true;
    }
}
