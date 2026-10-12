<?php

namespace App\Services\Apotek;

use App\Enums\Apotek\StatusResep;
use App\Exceptions\PelanggaranKeselamatanException;
use App\Models\Apotek\Resep;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Verifikasi resep: menjalankan gerbang keselamatan lalu menyimpan hasilnya.
 *
 * Inilah titik saat aturan SIMGOS sebenarnya ditegakkan. Resep ditulis
 * bebas; yang menentukan boleh tidaknya obat keluar adalah verifikasi ini.
 */
final class VerifikatorResep
{
    public function __construct(
        private readonly GerbangKeselamatan $gerbang,
        private readonly PenyusunKonteksGerbang $penyusun,
        private readonly PencatatBypass $pencatat,
    ) {}

    /**
     * Periksa resep tanpa mengubah apa pun.
     *
     * Dipakai layar konfirmasi agar petugas melihat seluruh temuan sekaligus
     * sebelum memutuskan.
     */
    public function periksa(Resep $resep, ?CarbonImmutable $tanggalPulang = null): HasilGerbang
    {
        return $this->gerbang->periksa($this->penyusun->untukResep($resep, $tanggalPulang));
    }

    /**
     * Peringatan tingkat pertama, tanpa memblokir.
     *
     * @return list<array<string, mixed>>
     */
    public function peringatan(Resep $resep, ?CarbonImmutable $tanggalPulang = null): array
    {
        return (new PeringatanResep)->untuk($this->penyusun->untukResep($resep, $tanggalPulang));
    }

    /**
     * Periksa resep tanpa mengubah status apa pun.
     *
     * Dipakai saat penyerahan untuk memastikan aturan masih terpenuhi antara
     * waktu verifikasi dan waktu penyerahan. Status tidak diubah karena resep
     * sudah berstatus diverifikasi; yang diulang adalah pemeriksaan aturannya.
     *
     * @param  list<int>  $temuanBypass
     *
     * @throws PelanggaranKeselamatanException
     */
    public function pastikanMasihAman(
        Resep $resep,
        array $temuanBypass = [],
        ?string $catatanBypass = null,
        ?CarbonImmutable $tanggalPulang = null,
    ): HasilGerbang {
        if (! $resep->items()->exists()) {
            throw PelanggaranKeselamatanException::resepKosong();
        }

        return $this->gerbang->pastikanLolos(
            $this->penyusun->untukResep($resep, $tanggalPulang),
            $temuanBypass,
            $catatanBypass,
        );
    }

    /**
     * Verifikasi resep dan tandai diverifikasi bila aman.
     *
     * @param  list<int>  $temuanBypass  Indeks temuan yang diputuskan dilewati.
     *
     * @throws PelanggaranKeselamatanException
     */
    public function verifikasi(
        Resep $resep,
        ?int $petugas,
        array $temuanBypass = [],
        ?string $catatanBypass = null,
        ?CarbonImmutable $tanggalPulang = null,
    ): HasilGerbang {
        if (! $resep->status->bolehKe(StatusResep::Diverifikasi)) {
            throw PelanggaranKeselamatanException::statusTidakLolos($resep->status->label());
        }

        // Resep kosong akan lolos semua gerbang karena tidak ada yang diperiksa.
        // Membiarkan itu terjadi berarti resep kosong dapat diverifikasi sebagai
        // aman, padahal tidak ada obat yang diverifikasi sama sekali.
        if (! $resep->items()->exists()) {
            throw PelanggaranKeselamatanException::resepKosong();
        }

        $hasil = $this->gerbang->pastikanLolos(
            $this->penyusun->untukResep($resep, $tanggalPulang),
            $temuanBypass,
            $catatanBypass,
        );

        return DB::transaction(function () use ($resep, $petugas, $hasil, $catatanBypass): HasilGerbang {
            if ($hasil->adaBypass()) {
                $this->pencatat->catat(
                    $hasil,
                    $resep->episodeRef(),
                    (string) $catatanBypass,
                    $petugas,
                );
            }

            $resep->update([
                'status' => StatusResep::Diverifikasi,
                'diverifikasi_oleh' => $petugas,
                'diverifikasi_pada' => now(),
            ]);

            return $hasil;
        });
    }
}
