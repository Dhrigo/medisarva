<?php

namespace Database\Seeders;

use App\Enums\JenisFasilitas;
use App\Enums\ModulKlinik;
use App\Models\Modul;
use App\Models\Settings\Setting_Fasilitas;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

class SettingFasilitasSeeder extends Seeder
{
    /**
     * Instalasi contoh untuk ketiga jenis fasilitas.
     *
     * Setiap instalasi berjalan pada database-nya sendiri, sehingga tabel
     * `setting_fasilitas` pada tiap instalasi hanya berisi satu baris.
     *
     * @var array<int, array{kode: string, nama: string, jenis: string, nib: string, kode_kemenkes: string}>
     */
    private array $instalasi = [
        [
            'kode' => 'PRATAM',
            'nama' => 'Klinik Pratam',
            'jenis' => JenisFasilitas::PRATAM->value,
            'nib' => '',
            'kode_kemenkes' => '',
        ],
        [
            'kode' => 'UTAMA',
            'nama' => 'Klinik Utama',
            'jenis' => JenisFasilitas::UTAMA->value,
            'nib' => '',
            'kode_kemenkes' => '',
        ],
        [
            'kode' => 'RS',
            'nama' => 'Rumah Sakit',
            'jenis' => JenisFasilitas::RUMAH_SAKIT->value,
            'nib' => '',
            'kode_kemenkes' => '',
        ],
        [
            'kode' => 'PUSKESMAS',
            'nama' => 'Puskesmas',
            'jenis' => JenisFasilitas::PUSKESMAS->value,
            'nib' => '',
            'kode_kemenkes' => '',
        ],
        [
            'kode' => 'MANDIRI',
            'nama' => 'Praktik Mandiri',
            'jenis' => JenisFasilitas::MANDIRI->value,
            'nib' => '',
            'kode_kemenkes' => '',
        ],
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->seedModul();
        $this->seedFasilitas();
    }

    private function seedModul(): void
    {
        foreach (ModulKlinik::cases() as $urutan => $modul) {
            Modul::updateOrCreate(
                ['kode' => $modul->value],
                [
                    'nama' => $modul->label(),
                    'deskripsi' => null,
                    'wajib' => in_array($modul, ModulKlinik::defaultAktif(), true),
                    'urutan' => $urutan,
                ],
            );
        }
    }

    private function seedFasilitas(): void
    {
        $instalasi = collect($this->instalasi)
            ->first(fn (array $row): bool => $row['kode'] === $this->kodeInstalasiAktif());

        if ($instalasi === null) {
            return;
        }

        $fasilitas = Setting_Fasilitas::updateOrCreate(
            ['kode' => $instalasi['kode']],
            [
                'nama' => $instalasi['nama'],
                'jenis' => $instalasi['jenis'],
                'nib' => $instalasi['nib'] ?: null,
                'kode_kemenkes' => $instalasi['kode_kemenkes'] ?: null,
                'aktif' => now(),
            ],
        );

        $semuaModul = Modul::all()->keyBy('kode');

        foreach (ModulKlinik::defaultAktif() as $modul) {
            $this->pasangModul($fasilitas, $semuaModul, $modul, true);
        }

        foreach (ModulKlinik::tambahanUntuk($instalasi['jenis']) as $modul) {
            $this->pasangModul($fasilitas, $semuaModul, $modul, true);
        }
    }

    /**
     * @param  Collection<string, Modul>  $semuaModul
     */
    private function pasangModul(
        Setting_Fasilitas $fasilitas,
        Collection $semuaModul,
        ModulKlinik $modul,
        bool $aktif,
    ): void {
        $baris = $semuaModul->get($modul->value);

        if ($baris === null) {
            return;
        }

        $fasilitas->modul()->syncWithoutDetaching([
            $baris->id => ['aktif' => $aktif],
        ]);
    }

    /**
     * Kode instalasi aktif, dibaca dari environment `KODE_FASILITAS`.
     */
    private function kodeInstalasiAktif(): string
    {
        $kode = env('KODE_FASILITAS');

        if (is_string($kode) && $kode !== '') {
            return strtoupper($kode);
        }

        return 'RS';
    }
}
