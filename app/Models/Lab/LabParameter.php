<?php

namespace App\Models\Lab;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LabParameter extends Model
{
    protected $table = 'lab_parameters';

    protected $fillable = [
        'kode',
        'nama',
        'satuan',
        'loinc',
        'metode',
        'numerik',
        'aktif',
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
            'numerik' => 'boolean',
            'aktif' => 'boolean',
            'urutan' => 'integer',
        ];
    }

    /**
     * @return HasMany<LabRentangRujukan, $this>
     */
    public function rentangs(): HasMany
    {
        return $this->hasMany(LabRentangRujukan::class, 'lab_parameter_id');
    }

    /**
     * Hasil laboratorium yang memakai parameter ini.
     *
     * Relasi ini mencegah master parameter dihapus fisik setelah hasil pernah
     * tercatat, sehingga rekam medis lama tetap dapat dibaca.
     *
     * @return HasMany<LabHasil, $this>
     */
    public function hasil(): HasMany
    {
        return $this->hasMany(LabHasil::class, 'lab_parameter_id');
    }

    /**
     * Rentang yang berlaku untuk usia dan jenis kelamin tertentu.
     *
     * Hanya rentang yang sudah ditandai terverifikasi yang dipakai. Angka
     * rujukan dari pedoman belum tentu sesuai dengan metode alat instalasi ini,
     * dan memakainya sebelum ditelaah berarti menyerahkan penilaian klinis pada
     * data yang belum divalidasi.
     *
     * Usia dalam bulan. Rentang paling spesifik lebih dulu: jenis kelamin
     * cocok lebih diutamakan daripada rentang untuk semua jenis kelamin,
     * dan batas usia yang sempit lebih diutamakan daripada rentang terbuka.
     */
    public function rentangsUntuk(int $usiaBulan, ?string $jenisKelamin = null): LabRentangRujukan
    {
        $terdaftar = $this->rentangs()
            ->where('aktif', true)
            ->where('terverifikasi', true)
            ->get()
            ->filter(function (LabRentangRujukan $rentang) use ($usiaBulan, $jenisKelamin): bool {
                // Kolom jenis_kelamin di-cast menjadi enum JenisKelamin, sedangkan
                // argumen datang sebagai string ('L' atau 'P'). Keduanya harus
                // dinormalkan sebelum dibandingkan.
                $genderRentang = $rentang->jenis_kelamin?->value;

                // Rentang yang dibatasi jenis kelamin hanya boleh dipakai bila
                // gender pasien diketahui. Bila gender pasien tidak diketahui,
                // memakai rentang gender tertentu berisiko salah menilai.
                if ($genderRentang !== null && $genderRentang !== $jenisKelamin) {
                    return false;
                }

                if ($rentang->usia_min_bulan !== null && $usiaBulan < $rentang->usia_min_bulan) {
                    return false;
                }

                if ($rentang->usia_max_bulan !== null && $usiaBulan > $rentang->usia_max_bulan) {
                    return false;
                }

                return true;
            })
            ->sortByDesc(function (LabRentangRujukan $rentang): int {
                // Urut dari paling spesifik: jenis kelamin cocok, lalu rentang
                // usia sempit. Rentang tanpa batas usia dianggap tidak spesifik.
                $skorJenisKelamin = $rentang->jenis_kelamin !== null ? 10_000 : 0;

                $skorUsia = match (true) {
                    $rentang->usia_min_bulan !== null && $rentang->usia_max_bulan !== null => 10_000 - ($rentang->usia_max_bulan - $rentang->usia_min_bulan),
                    default => 0,
                };

                return $skorJenisKelamin + max($skorUsia, 0);
            })
            ->first();

        if ($terdaftar === null) {
            $masihBelumTerverifikasi = $this->rentangs()
                ->where('aktif', true)
                ->where('terverifikasi', false)
                ->exists();

            throw new \RuntimeException($masihBelumTerverifikasi
                ? "Rentang rujukan '{$this->nama}' untuk usia {$usiaBulan} bulan belum diverifikasi kepala laboratorium."
                : "Rentang rujukan untuk parameter '{$this->nama}' pada usia {$usiaBulan} bulan belum diatur.");
        }

        return $terdaftar;
    }
}
