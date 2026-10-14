<?php

namespace App\Services\Prog;

use App\Models\Prog\PisPkIndikator;
use App\Models\Prog\PisPkKeluarga;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Keluarga PIS-PK + 12 indikator IKS (PMK 39/2016) beserta hitung IKS.
 *
 * Aturan yang ditegakkan:
 * - keluarga unik per no_kk via updateOrCreate;
 * - kode indikator wajib salah satu dari 12 kode tetap IKS01..IKS12;
 * - IKS = indikator sehat & berlaku / seluruh berlaku * 100 (1 desimal);
 * - kategori: sehat >= 80, pra 50-79, tidak < 50.
 */
final class LayananPisPk
{
    /**
     * 12 kode indikator tetap PIS-PK (PMK 39/2016).
     *
     * @var list<string>
     */
    public const KODE_INDIKATOR = [
        'IKS01',
        'IKS02',
        'IKS03',
        'IKS04',
        'IKS05',
        'IKS06',
        'IKS07',
        'IKS08',
        'IKS09',
        'IKS10',
        'IKS11',
        'IKS12',
    ];

    /**
     * Simpan keluarga; idempoten per no_kk.
     *
     * @param  array<string, mixed>  $data
     */
    public function simpanKeluarga(array $data): PisPkKeluarga
    {
        return DB::transaction(function () use ($data): PisPkKeluarga {
            return PisPkKeluarga::query()->updateOrCreate(
                ['no_kk' => (string) ($data['no_kk'] ?? '')],
                [
                    'alamat' => $data['alamat'] ?? null,
                    'jml_anggota' => (int) ($data['jml_anggota'] ?? 0),
                ],
            )->fresh();
        });
    }

    /**
     * Tetapkan satu indikator IKS pada keluarga; idempoten per (keluarga, kode).
     */
    public function setIndikator(PisPkKeluarga|int $keluarga, string $kode, bool $nilai, bool $berlaku = true): PisPkIndikator
    {
        if (! in_array($kode, self::KODE_INDIKATOR, true)) {
            throw new RuntimeException("Kode indikator PIS-PK tidak valid: {$kode}. Gunakan IKS01..IKS12.");
        }

        $keluargaId = $keluarga instanceof PisPkKeluarga ? (int) $keluarga->id : (int) $keluarga;

        PisPkKeluarga::query()->findOrFail($keluargaId);

        return DB::transaction(function () use ($keluargaId, $kode, $nilai, $berlaku): PisPkIndikator {
            return PisPkIndikator::query()->updateOrCreate(
                ['keluarga_id' => $keluargaId, 'kode' => $kode],
                ['nilai' => $nilai, 'berlaku' => $berlaku],
            )->fresh();
        });
    }

    /**
     * Hitung IKS satu keluarga beserta kategorinya.
     *
     * @return array{iks: float, kategori: string, berlaku: int, sehat: int}
     */
    public function hitungIks(int $keluargaId): array
    {
        $baris = PisPkIndikator::query()
            ->where('keluarga_id', $keluargaId)
            ->where('berlaku', true)
            ->get();

        if ($baris->isEmpty()) {
            return ['iks' => 0.0, 'kategori' => 'tidak', 'berlaku' => 0, 'sehat' => 0];
        }

        $sehat = $baris->where('nilai', true)->count();
        $iks = round($sehat / $baris->count() * 100, 1);

        return [
            'iks' => $iks,
            'kategori' => $this->kategori($iks),
            'berlaku' => $baris->count(),
            'sehat' => $sehat,
        ];
    }

    /**
     * Kategori keluarga dari nilai IKS.
     */
    public function kategori(float $iks): string
    {
        if ($iks >= 80) {
            return 'sehat';
        }

        if ($iks >= 50) {
            return 'pra';
        }

        return 'tidak';
    }
}
