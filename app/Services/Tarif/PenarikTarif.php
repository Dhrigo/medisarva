<?php

namespace App\Services\Tarif;

use App\Models\Master\MatriksTarif\TarifTindakan;
use App\Models\Module\Master\Data\Medis\Tindakan;
use Illuminate\Support\Collection;

/**
 * Penarik tarif tindakan mengikuti kepatuhan harga reguler (temuan #16).
 *
 * Urutan prioritas resolusi untuk satu tindakan:
 *   1. Matriks SK penjamin + kelas cocok,
 *   2. Matriks SK penjamin cocok (kelas bebas),
 *   3. Matriks SK kelas cocok (penjamin bebas),
 *   4. Matriks SK umum (tanpa penjamin maupun kelas),
 *   5. Harga master tindakan (fallback lama, tanpa SK).
 *
 * Harga dari matriks selalu disertai nomor SK dan tanggal SK sebagai bukti
 * kepatuhan. Harga master tidak membawa SK — itu sinyal bagi kasir bahwa
 * tarif belum dipadinkan dengan SK.
 */
final class PenarikTarif
{
    /**
     * Daftar tindakan master dengan harga terresolusi per kunjungan.
     *
     * @param  Collection<int, Tindakan>  $tindakans
     * @return Collection<int, array<string, mixed>>
     */
    public function lengkapiHarga(Collection $tindakans, ?int $penjaminId = null, ?int $kelasRawat = null): Collection
    {
        return $tindakans->map(function (Tindakan $tindakan) use ($penjaminId, $kelasRawat): array {
            $tarif = $this->tarifTindakan($tindakan->id, $penjaminId, $kelasRawat);

            return [
                // Kolom master lama dipertahankan agar perilaku front-end tetap.
                'id' => $tindakan->id,
                'nama' => $tindakan->nama,
                'kode' => $tindakan->kode,
                'kategori' => $tindakan->kategori,
                'tarif_dokter' => $tindakan->tarif_dokter,
                'tarif_perawat' => $tindakan->tarif_perawat,
                'tarif_total' => $tindakan->tarif_total,
                // Kolom hasil resolusi matriks (kepatuhan #16).
                'harga_matriks' => $tarif->sumber === 'matriks' ? $tarif->harga : null,
                'sumber_tarif' => $tarif->sumber,
                'nomor_sk' => $tarif->nomorSk,
                'tanggal_sk' => $tarif->tanggalSk,
            ];
        });
    }

    /**
     * Harga satu tindakan: matriks SK dulu, master tindakan sebagai tampalan.
     */
    public function tarifTindakan(int $tindakanId, ?int $penjaminId = null, ?int $kelasRawat = null): HargaTarif
    {
        $terbaik = TarifTindakan::query()
            ->where('tindakan_id', $tindakanId)
            ->orderBy('id')
            ->get()
            ->map(fn (TarifTindakan $tarif): ?array => $this->kandidat($tarif, $penjaminId, $kelasRawat))
            ->filter()
            ->sortByDesc(fn (array $kandidat): int => $kandidat['skor'])
            ->first();

        if ($terbaik !== null) {
            return new HargaTarif(
                harga: $terbaik['tarif'],
                sumber: 'matriks',
                nomorSk: $terbaik['nomor_sk'],
                tanggalSk: $terbaik['tanggal_sk'],
            );
        }

        $tindakan = Tindakan::query()->find($tindakanId);

        return new HargaTarif(
            harga: (float) ($tindakan?->tarif_total ?? 0),
            sumber: 'master',
            nomorSk: null,
            tanggalSk: null,
        );
    }

    /**
     * Jejak tarif untuk baris tindakan yang baru disimpan di SOAP.
     *
     * Harga pada baris diperiksa ulang terhadap resolusi matriks: bila sama,
     * baris dinyatakan berasal dari matriks/master dan ikut membawa SK;
     * bila berbeda, dokter memakai harga manual dan jejak SK dilepas.
     * Semua gagal cari kode tindakan menganggap manual.
     *
     * @return array{sumber_tarif: string, nomor_sk: string|null, tanggal_sk: string|null}
     */
    public function jejakBarisSoap(string $kodeTindakan, ?float $hargaTerkirim, ?int $penjaminId = null, ?int $kelasRawat = null): array
    {
        $idTindakan = Tindakan::query()->where('kode', $kodeTindakan)->value('id');

        if ($idTindakan === null || $hargaTerkirim === null) {
            return ['sumber_tarif' => 'manual', 'nomor_sk' => null, 'tanggal_sk' => null];
        }

        $tarif = $this->tarifTindakan($idTindakan, $penjaminId, $kelasRawat);

        if (abs($hargaTerkirim - $tarif->harga) < 0.005) {
            return ['sumber_tarif' => $tarif->sumber, 'nomor_sk' => $tarif->nomorSk, 'tanggal_sk' => $tarif->tanggalSk];
        }

        return ['sumber_tarif' => 'manual', 'nomor_sk' => null, 'tanggal_sk' => null];
    }

    /**
     * Kandidat satu baris matriks terhadap konteks kunjungan.
     *
     * Sebuah baris hanya dipertimbangkan bila cocok: penjamin sama, kelas
     * sama, atau baris umum (tanpa penjamin maupun kelas). Skor menuntun
     * kecocokan yang paling spesifik dimenangkan.
     *
     * @return array{tarif: float, nomor_sk: string|null, tanggal_sk: string|null, skor: int}|null
     */
    private function kandidat(TarifTindakan $tarif, ?int $penjaminId, ?int $kelasRawat): ?array
    {
        $cocokPenjamin = $tarif->penjamin_id !== null && $tarif->penjamin_id === $penjaminId && $penjaminId !== null ? 1 : 0;
        $cocokKelas = $tarif->kelas_rawat !== null && $tarif->kelas_rawat === $kelasRawat && $kelasRawat !== null ? 1 : 0;
        $umum = $tarif->penjamin_id === null && $tarif->kelas_rawat === null ? 1 : 0;

        $skor = ($cocokPenjamin + $cocokKelas) * 10 + $umum;

        if ($skor === 0) {
            return null;
        }

        return [
            'tarif' => (float) $tarif->tarif,
            'nomor_sk' => $tarif->nomor_sk,
            'tanggal_sk' => $tarif->tanggal_sk?->toDateString(),
            'skor' => $skor,
        ];
    }
}
