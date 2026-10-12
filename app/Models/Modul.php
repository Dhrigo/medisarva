<?php

namespace App\Models;

use App\Enums\ModulKlinik;
use App\Models\Settings\Setting_Fasilitas;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Modul extends Model
{
    protected $table = 'modul';

    protected $fillable = [
        'kode',
        'nama',
        'deskripsi',
        'wajib',
        'urutan',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'wajib' => 'boolean',
            'urutan' => 'integer',
        ];
    }

    /**
     * @return BelongsToMany<Setting_Fasilitas, $this>
     */
    public function fasilitas(): BelongsToMany
    {
        return $this->belongsToMany(Setting_Fasilitas::class, 'setting_fasilitas_modul')
            ->withPivot('aktif')
            ->withTimestamps();
    }

    /**
     * Apakah modul ini hanya relevan untuk rumah sakit.
     */
    public function hanyaRumahSakit(): bool
    {
        return ModulKlinik::tryFrom($this->kode)?->isRumahSakitOnly() ?? false;
    }
}
