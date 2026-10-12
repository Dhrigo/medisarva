<?php

namespace App\Models\Settings;

use App\Enums\JenisFasilitas;
use App\Enums\ModulKlinik;
use App\Models\Modul;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class Setting_Fasilitas extends Model
{
    protected $table = 'setting_fasilitas';

    protected $fillable = [
        'kode',
        'nama',
        'jenis',
        'alamat',
        'telepon',
        'email',
        'website',
        'nib',
        'kode_kemenkes',
        'aktif',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jenis' => JenisFasilitas::class,
            'aktif' => 'datetime',
        ];
    }

    /**
     * Modul yang benar-benar aktif pada instalasi ini.
     *
     * Fallback ke {@see ModulKlinik::defaultAktif()} digabung
     * {@see ModulKlinik::tambahanUntuk()} bila baris pivot belum di-seed,
     * sehingga instalasi baru tetap punya daftar modul yang masuk akal.
     *
     * @return Collection<int, string>
     */
    public function modulAktif(): Collection
    {
        if (! $this->relationLoaded('modul')) {
            $this->load('modul');
        }

        $terpasang = $this->modul->where('pivot.aktif', true)->pluck('kode');

        if ($terpasang->isNotEmpty()) {
            return $terpasang->values();
        }

        return collect(ModulKlinik::defaultAktif())
            ->merge(ModulKlinik::tambahanUntuk($this->jenis->value))
            ->unique(fn (ModulKlinik $modul): string => $modul->value)
            ->map(fn (ModulKlinik $modul): string => $modul->value)
            ->values();
    }

    /**
     * Apakah modul dengan kode tersebut boleh dibuka pada instalasi ini?
     */
    public function bolehModul(string $kodeModul): bool
    {
        return $this->modulAktif()->contains($kodeModul);
    }

    public function supportsInap(): bool
    {
        return $this->jenis->supportsInap();
    }

    /**
     * @return BelongsToMany<Modul, $this>
     */
    public function modul(): BelongsToMany
    {
        return $this->belongsToMany(
            Modul::class,
            'setting_fasilitas_modul',
            'setting_fasilitas_id',
            'modul_id',
        )
            ->withPivot('aktif')
            ->withTimestamps();
    }

    /**
     * Instalasi aktif saat ini, dibungkus cache ringan.
     */
    public static function aktif(): ?self
    {
        return Cache::remember('setting_fasilitas.aktif', 300, function (): ?self {
            return static::query()
                ->whereNotNull('aktif')
                ->orderByDesc('aktif')
                ->first() ?? static::query()->first();
        });
    }
}
