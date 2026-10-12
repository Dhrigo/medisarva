<?php

namespace App\Services\Pelayanan;

use App\Enums\JenisSkalaPenilaian;
use App\Exceptions\PelayananException;
use App\Models\Module\Pemdaftaran\Pendaftaran;
use App\Models\Pelayanan\Penilaian;
use Illuminate\Support\Facades\DB;

/**
 * Skala penilaian satu-tabel dengan skor dihitung SERVER (N-40).
 *
 * Temuan terverifikasi: SIMGOS menghitung EWSS/PEWSS/GCS di bundel JS dan
 * skor Morse di stored procedure. Apps Klinik menentukan sebaliknya: skor
 * selalu dihitung server dari komponen; nilai dari klien tidak pernah
 * diterima. Aturan pertama yang aktif: Morse Fall Risk.
 */
final class LayananPenilaian
{
    /**
     * @param  array<string, int>  $komponen
     */
    public function catat(Pendaftaran $pendaftaran, JenisSkalaPenilaian $jenis, array $komponen, ?string $kesimpulan = null, ?int $dibuatOleh = null): Penilaian
    {
        if ($komponen === []) {
            throw PelayananException::komponenTidakValid('(kosong)');
        }

        return DB::transaction(function () use ($pendaftaran, $jenis, $komponen, $kesimpulan, $dibuatOleh): Penilaian {
            $skor = $this->hitungSkor($jenis, $komponen);

            return Penilaian::updateOrCreate([
                'pendaftaran_id' => $pendaftaran->id,
                'jenis_skala' => $jenis->name,
            ], [
                'komponen' => $komponen,
                'skor' => $skor,
                'kesimpulan' => $kesimpulan,
                'dibuat_oleh' => $dibuatOleh,
            ]);
        });
    }

    /**
     * @param  array<string, int>  $komponen
     */
    private function hitungSkor(JenisSkalaPenilaian $jenis, array $komponen): ?int
    {
        return match ($jenis) {
            JenisSkalaPenilaian::MORSE => $this->skorMorse($komponen),
            default => null,
        };
    }

    /**
     * @param  array<string, int>  $komponen
     */
    private function skorMorse(array $komponen): int
    {
        $aturan = AturanSkala::morse();
        $skor = 0;

        foreach ($aturan as $namaKomponen => $pilihanSkor) {
            $nilai = $komponen[$namaKomponen] ?? null;

            if ($nilai === null) {
                throw PelayananException::komponenTidakValid($namaKomponen);
            }

            if (! isset($pilihanSkor[$nilai])) {
                throw PelayananException::komponenTidakValid($namaKomponen.'='.$nilai);
            }

            $skor += $pilihanSkor[$nilai];
        }

        return $skor;
    }
}
