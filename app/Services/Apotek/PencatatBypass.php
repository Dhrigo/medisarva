<?php

namespace App\Services\Apotek;

use App\Enums\Apotek\PelanggaranKeselamatan;
use App\Exceptions\PelanggaranKeselamatanException;
use App\Models\Apotek\AuditBypass;
use Illuminate\Support\Facades\DB;

/**
 * Mencatat penggunaan bypass aturan keselamatan obat.
 *
 * Bypass hanya sah bila disertai alasan tertulis dan nama petugas. Tanpa
 * keduanya, episode tidak dapat ditutup karena aturan tetap dianggap belum
 * terpenuhi.
 */
final class PencatatBypass
{
    /**
     * Catat seluruh temuan yang diputuskan dilewati.
     *
     * Semua pencatatan berjalan dalam satu transaksi agar tidak mungkin ada
     * temuan yang tercatat tanpa petugas, atau sebaliknya.
     *
     * @param  array<string, array{kode: string, nama: string}>  $petaBarang
     * @return list<AuditBypass>
     *
     * @throws PelanggaranKeselamatanException
     */
    public function catat(
        HasilGerbang $hasil,
        string $episodeRef,
        string $alasan,
        ?int $disetujuiOleh,
        array $petaBarang = [],
    ): array {
        $alasan = trim($alasan);

        if ($alasan === '') {
            throw PelanggaranKeselamatanException::alasanKosong();
        }

        $terpilih = $this->terpilih($hasil);

        return DB::transaction(function () use ($terpilih, $episodeRef, $alasan, $disetujuiOleh, $petaBarang): array {
            $tersimpan = [];

            foreach ($terpilih as $temuan) {
                $kode = (string) ($temuan['context']['kode_barang'] ?? '');
                $barang = $petaBarang[$kode] ?? null;

                $tersimpan[] = AuditBypass::create([
                    'episode_ref' => $episodeRef,
                    'kode_barang' => (string) ($barang['kode'] ?? $kode),
                    'nama_barang' => (string) ($barang['nama'] ?? $temuan['context']['nama'] ?? ''),
                    'jenis_pelanggaran' => (string) $temuan['jenis'],
                    'rincian' => $temuan,
                    'alasan' => $alasan,
                    'disetujui_oleh' => $disetujuiOleh,
                    'disetujui_pada' => now(),
                ]);
            }

            return $tersimpan;
        });
    }

    /**
     * @return list<array<string, mixed>>
     *
     * @throws PelanggaranKeselamatanException
     */
    private function terpilih(HasilGerbang $hasil): array
    {
        $terpilih = [];

        foreach ($hasil->temuanBypass as $indeks) {
            $temuan = $hasil->temuan[$indeks] ?? null;

            if ($temuan === null) {
                throw PelanggaranKeselamatanException::bypassTidakValid($indeks);
            }

            if (! $temuan->bolehDilewati()) {
                throw PelanggaranKeselamatanException::tidakBolehDilewati($temuan->jenis->label());
            }

            $terpilih[] = $temuan->keArray();
        }

        return $terpilih;
    }

    /**
     * @return array<string, int>
     */
    public function hitungPerJenis(string $episodeRef): array
    {
        return AuditBypass::query()
            ->where('episode_ref', $episodeRef)
            ->selectRaw('jenis_pelanggaran, count(*) as jumlah')
            ->groupBy('jenis_pelanggaran')
            ->pluck('jumlah', 'jenis_pelanggaran')
            ->map(fn ($nilai): int => (int) $nilai)
            ->all();
    }

    /**
     * @return list<AuditBypass>
     */
    public function riwayat(string $episodeRef): array
    {
        return AuditBypass::query()
            ->with('petugas:id,name,username')
            ->where('episode_ref', $episodeRef)
            ->orderByDesc('id')
            ->get()
            ->all();
    }

    /**
     * Daftar jenis aturan yang boleh dilewati, untuk ditampilkan di antarmuka.
     *
     * @return list<string>
     */
    public static function jenisYangBolehDilewati(): array
    {
        return array_values(array_map(
            fn (PelanggaranKeselamatan $jenis): string => $jenis->label(),
            array_filter(PelanggaranKeselamatan::cases(), fn ($j): bool => $j->bypassable()),
        ));
    }
}
