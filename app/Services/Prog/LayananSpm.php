<?php

namespace App\Services\Prog;

use App\Models\Prog\SpmCapaian;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Penyusunan capaian SPM per indikator + periode bulanan.
 *
 * Aturan yang ditegakkan:
 * - satu baris per (indikator, periode) via updateOrCreate;
 * - periode memakai format YYYY-MM;
 * - ringkasan menyertakan persen = capaian/target * 100 (1 desimal).
 */
final class LayananSpm
{
    /**
     * Susun capaian SPM; idempoten per kunci unik.
     *
     * @param  array<string, mixed>  $data
     */
    public function susun(array $data): SpmCapaian
    {
        $periode = (string) ($data['periode'] ?? '');

        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $periode) !== 1) {
            throw new RuntimeException('Periode SPM tidak valid. Gunakan format YYYY-MM.');
        }

        return DB::transaction(function () use ($data, $periode): SpmCapaian {
            return SpmCapaian::query()->updateOrCreate(
                [
                    'indikator' => (string) ($data['indikator'] ?? ''),
                    'periode' => $periode,
                ],
                [
                    'target' => (float) ($data['target'] ?? 0),
                    'capaian' => (float) ($data['capaian'] ?? 0),
                ],
            )->fresh();
        });
    }

    /**
     * Daftar capaian satu periode beserta persen ketercapaian.
     *
     * @return Collection<int, SpmCapaian>
     */
    public function ringkasan(string $periode): Collection
    {
        /** @var Collection<int, SpmCapaian> $daftar */
        $daftar = SpmCapaian::query()
            ->where('periode', $periode)
            ->orderBy('indikator')
            ->get();

        return $daftar->each(function (SpmCapaian $baris): void {
            $target = (float) $baris->target;
            $baris->setAttribute(
                'persen',
                $target > 0 ? round((float) $baris->capaian / $target * 100, 1) : 0.0
            );
        });
    }
}
