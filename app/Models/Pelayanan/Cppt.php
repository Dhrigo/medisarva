<?php

namespace App\Models\Pelayanan;

use App\Models\Module\Pasien\Pasien;
use App\Models\Module\Pemdaftaran\Pendaftaran;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Satu entri CPPT berformat SOAP.
 *
 * Entri final bersifat immutable. Koreksi dilakukan dengan entri baru yang
 * merujuk entri lama lewat `mengoreksi_cppt_id`, sehingga riwayat penilaian
 * tidak pernah hilang.
 */
class Cppt extends Model
{
    protected $table = 'cppts';

    protected $fillable = [
        'pendaftaran_id',
        'pasien_id',
        'oleh',
        'status',
        'subjektif',
        'objektif',
        'asesmen',
        'rencana',
        'mengoreksi_cppt_id',
        'diverifikasi_oleh',
        'diverifikasi_pada',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'pasien_id' => 'integer',
            'pendaftaran_id' => 'integer',
            'diverifikasi_pada' => 'datetime',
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
     * @return HasMany<Cppt, $this>
     */
    public function koreksi(): HasMany
    {
        return $this->hasMany(Cppt::class, 'mengoreksi_cppt_id');
    }

    public function final(): bool
    {
        return $this->status === 'final';
    }
}
