<?php

namespace App\Models\Obstetri;

use App\Models\Module\Pasien\Pasien;
use App\Models\Module\Pemdaftaran\Pendaftaran;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Satu persalinan beserta pegel yang mengharuskan tingkat penyulit tersedia
 * bila diberikan sebab bila penyulit maternal atau neonatal dapat memusingkan
 * hadirnya sticker rawat inap.
 */
class Persalinan extends Model
{
    protected $table = 'persalinans';

    protected $fillable = [
        'pendaftaran_id',
        'pasien_id',
        'cara',
        'tanggal_persalinan',
        'umur_gestasi_minggu',
        'penyulit_maternal',
        'penyulit_neonatal',
        'oleh',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_persalinan' => 'datetime',
            'umur_gestasi_minggu' => 'integer',
            'penyulit_maternal' => 'string',
            'penyulit_neonatal' => 'string',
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
     * Daftar bayi yang lahir dari persalinan ini.
     *
     * @return HasMany<Kelahiran, $this>
     */
    public function kelahirans(): HasMany
    {
        return $this->hasMany(Kelahiran::class, 'persalinan_id');
    }
}
