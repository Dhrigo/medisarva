<?php

namespace App\Services\Apotek;

use App\Enums\Apotek\PelanggaranKeselamatan;
use App\Exceptions\PelanggaranKeselamatanException;

/**
 * Gerbang keselamatan obat, satu-satunya tempat aturan ditegakkan.
 *
 * SIMGOS memeriksa enam validasi di `KunjunganService.php` saat kunjungan
 * ditutup dan mengembalikan `ApiProblem(405)` sehingga episode gagal
 * difinalisasi. Peringatan yang lebih halus hanya muncul waktu resep dibuat
 * dan tidak pernah memblokir.
 *
 * Apps Clinic memindahkan seluruh aturan ke satu tempat yang dapat diuji,
 * lalu membedakan aturan yang boleh dilewati dari yang tidak. Bypass tetap
 * diperbolehkan untuk dua jenis restriksi, tetapi harus dicatat beserta
 * petugasnya; sisanya tidak dapat dibenarkan.
 */
final class GerbangKeselamatan
{
    /**
     * Periksa seluruh aturan dan kembalikan temuan.
     *
     * Fungsi ini tidak melempar galat; pemanggil memutuskan memakai
     * `pastikanBolehDfinalisasi()` atau membaca `memblokir()` sendiri.
     */
    public function periksa(KonteksGerbang $konteks): HasilGerbang
    {
        return new HasilGerbang($this->kumpulkanTemuan($konteks));
    }

    /**
     * Periksa lalu Lempar galat bila ada aturan yang tidak boleh dilewati.
     *
     * @param  list<int>  $temuanBypass  Indeks temuan yang dicatat sebagai bypass.
     *
     * @throws PelanggaranKeselamatanException
     */
    public function pastikanLolos(
        KonteksGerbang $konteks,
        array $temuanBypass = [],
        ?string $catatanBypass = null,
    ): HasilGerbang {
        $dini = $this->periksa($konteks);

        foreach ($temuanBypass as $index) {
            $temuan = $dini->temuan[$index] ?? null;

            // Indeks yang tidak menunjuk temuan nyata berarti permintaan bypass
            // dibuat buta; menerimanya tanpa jejak akan menutup jalur Pencilan yang tidak diaudit.
            if ($temuan === null) {
                throw PelanggaranKeselamatanException::bypassTidakValid($index);
            }

            // Melewati aturan yang tidak boleh dilewati ditolak dengan sengaja,
            // bukan diam-diam diterima.
            if (! $temuan->bolehDilewati()) {
                throw PelanggaranKeselamatanException::tidakBolehDilewati($temuan->jenis->label());
            }
        }

        // Pemeriksaan pemblokiran dilakukan pada hasil yang indeks bypassnya
        // sudah dipasang, bukan pada hasil mentah. Bila dibalik, setiap bypass
        // yang sah akan ditolak oleh temuan yang justru dilewatinya.
        $hasil = new HasilGerbang($dini->temuan, $temuanBypass, $catatanBypass);

        $hasil->pastikanBolehDfinalisasi();

        return $hasil;
    }

    /**
     * @return list<TemuanKeselamatan>
     */
    private function kumpulkanTemuan(KonteksGerbang $konteks): array
    {
        return [
            ...$this->periksaTanggal($konteks),
            ...$this->periksaDuplikasi($konteks),
            ...$this->periksaStok($konteks),
            ...$this->periksaRestriksiHari($konteks),
            ...$this->periksaRestriksiVariabel($konteks),
            ...$this->periksaRestriksiDimensi($konteks),
            ...$this->periksaSisaLayanan($konteks),
            ...$this->periksaAsalResep($konteks),
        ];
    }

    /**
     * Tanggal tindakan tidak boleh melewati tanggal pulang.
     *
     * @return list<TemuanKeselamatan>
     */
    private function periksaTanggal(KonteksGerbang $konteks): array
    {
        if ($konteks->tanggalPulang === null) {
            return [];
        }

        if ($konteks->tanggalTindakan->lessThanOrEqualTo($konteks->tanggalPulang)) {
            return [];
        }

        return [new TemuanKeselamatan(
            PelanggaranKeselamatan::TanggalMelampauiPulang,
            "Tanggal tindakan {$konteks->tanggalTindakan->toDateString()} melewati tanggal pulang "
            .$konteks->tanggalPulang->toDateString().'.',
            [
                'tanggal_tindakan' => $konteks->tanggalTindakan->toDateString(),
                'tanggal_pulang' => $konteks->tanggalPulang->toDateString(),
            ],
        )];
    }

    /**
     * Item terduplikasi di ruang yang sama.
     *
     * Dua baris dengan nama obat sama pada ruang berbeda bukan duplikasi,
     * karena memang diberikan di tempat berbeda.
     *
     * @return list<TemuanKeselamatan>
     */
    private function periksaDuplikasi(KonteksGerbang $konteks): array
    {
        $terlihat = [];

        foreach ($konteks->items as $item) {
            $terlihat[$item->kunciDuplikasi()][] = $item;
        }

        $temuan = [];

        foreach ($terlihat as $baris) {
            if (count($baris) < 2) {
                continue;
            }

            $temuan[] = new TemuanKeselamatan(
                PelanggaranKeselamatan::ItemTerduplikasi,
                'Baris resep memuat '.count($baris)."x {$baris[0]->nama} pada ruang yang sama.",
                [
                    'nama' => $baris[0]->nama,
                    'ruang_id' => $baris[0]->ruangId,
                    'jumlah_baris' => count($baris),
                    'item_ids' => array_map(fn (ItemResep $item): int => $item->id, $baris),
                ],
            );
        }

        return $temuan;
    }

    /**
     * Jumlah obat tidak boleh melebihi stok yang tersedia.
     *
     * @return list<TemuanKeselamatan>
     */
    private function periksaStok(KonteksGerbang $konteks): array
    {
        $diminta = [];

        foreach ($konteks->items as $item) {
            if ($item->kodeBarang === '') {
                continue;
            }

            // Kunci harus diinisialisasi lebih dulu; `+=` pada kunci yang belum
            // ada memunculkan warning PHP di setiap resep.
            $diminta[$item->kodeBarang] ??= ['nama' => $item->nama, 'qty' => 0.0];
            $diminta[$item->kodeBarang]['qty'] += $item->qty;
        }

        $temuan = [];

        foreach ($diminta as $kode => $data) {
            $tersedia = $konteks->stok[$kode] ?? null;

            // Stok yang tidak diketahui tidak boleh dianggap cukup.
            if ($tersedia === null) {
                $temuan[] = new TemuanKeselamatan(
                    PelanggaranKeselamatan::StokTidakCukup,
                    "Stok {$data['nama']} tidak tercatat sehingga jumlah tidak dapat dipastikan.",
                    ['kode_barang' => $kode, 'nama' => $data['nama'], 'diminta' => $data['qty']],
                );

                continue;
            }

            if ($data['qty'] <= $tersedia) {
                continue;
            }

            $temuan[] = new TemuanKeselamatan(
                PelanggaranKeselamatan::StokTidakCukup,
                sprintf(
                    'Jumlah %s diminta %s, stok tersedia %s.',
                    $data['nama'],
                    $this->format($data['qty']),
                    $this->format($tersedia),
                ),
                [
                    'kode_barang' => $kode,
                    'nama' => $data['nama'],
                    'diminta' => $data['qty'],
                    'tersedia' => $tersedia,
                ],
            );
        }

        return $temuan;
    }

    /**
     * Obat tertentu hanya boleh diberikan pada hari tertentu.
     *
     * @return list<TemuanKeselamatan>
     */
    private function periksaRestriksiHari(KonteksGerbang $konteks): array
    {
        $hari = $konteks->hariPelayanan();
        $temuan = [];

        foreach ($konteks->items as $item) {
            $hariDiizinkan = $konteks->restriksiHari[$item->kodeBarang] ?? null;

            if ($hariDiizinkan === null || in_array($hari, $hariDiizinkan, true)) {
                continue;
            }

            $temuan[] = new TemuanKeselamatan(
                PelanggaranKeselamatan::RestriksiHari,
                sprintf(
                    '%s hanya boleh diberikan pada hari %s, sedangkan pelayanan dilakukan hari %s.',
                    $item->nama,
                    $this->formatHari($hariDiizinkan),
                    $this->namaHari($hari),
                ),
                [
                    'item_id' => $item->id,
                    'kode_barang' => $item->kodeBarang,
                    'nama' => $item->nama,
                    'hari_pelayanan' => $hari,
                    'hari_diizinkan' => $hariDiizinkan,
                ],
            );
        }

        return $temuan;
    }

    /**
     * Obat dapat dibatasi berdasarkan formularium, diagnosis, atau DPJP.
     *
     * @return list<TemuanKeselamatan>
     */
    private function periksaRestriksiVariabel(KonteksGerbang $konteks): array
    {
        $temuan = [];

        foreach ($konteks->items as $item) {
            $syarat = $konteks->restriksiVariabel[$item->kodeBarang] ?? null;

            if ($syarat === null) {
                continue;
            }

            $pelanggaran = [];

            // Formularium: obat formularium X hanya boleh dipakai pada resep
            // formularium yang sama atau lebih tinggi.
            if (isset($syarat['formularium']) && $konteks->formulariumResep < $syarat['formularium']) {
                $pelanggaran[] = sprintf(
                    'memerlukan formularium %d sedangkan resep berformularium %d',
                    $syarat['formularium'],
                    $konteks->formulariumResep,
                );
            }

            if (isset($syarat['diagnosis']) && $syarat['diagnosis'] !== []) {
                $cocok = array_intersect($syarat['diagnosis'], $konteks->diagnosis) !== [];

                if (! $cocok) {
                    $pelanggaran[] = 'hanya diindikasikan untuk diagnosis '
                        .implode(', ', $syarat['diagnosis'])
                        .' yang tidak tercantum pada episode ini';
                }
            }

            if (isset($syarat['dpjp']) && $syarat['dpjp'] !== []) {
                $cocok = array_intersect($syarat['dpjp'], $konteks->dpjp) !== [];

                if (! $cocok) {
                    $pelanggaran[] = 'hanya untuk DPJP '
                        .implode(', ', $syarat['dpjp'])
                        .' yang tidak menjadi penanggung jawab pasien';
                }
            }

            if ($pelanggaran === []) {
                continue;
            }

            $temuan[] = new TemuanKeselamatan(
                PelanggaranKeselamatan::RestriksiVariabel,
                $item->nama.': '.implode('; ', $pelanggaran).'.',
                [
                    'item_id' => $item->id,
                    'kode_barang' => $item->kodeBarang,
                    'nama' => $item->nama,
                    'pelanggaran' => $pelanggaran,
                ],
            );
        }

        return $temuan;
    }

    /**
     * Obat dapat dibatasi berdasarkan dimensi pasien: jenis kelamin dan usia.
     *
     * Dua dimensi sisa dari tujuh dimensi restriksi SIMGOS (N-60.9) yang
     * belum terdapat pada tabel hari dan variabel.
     *
     * @return list<TemuanKeselamatan>
     */
    private function periksaRestriksiDimensi(KonteksGerbang $konteks): array
    {
        if ($konteks->restriksiDimensi === []) {
            return [];
        }

        $temuan = [];

        foreach ($konteks->items as $item) {
            $atur = $konteks->restriksiDimensi[$item->kodeBarang] ?? null;

            if ($atur === null) {
                continue;
            }

            $pelanggaran = [];

            if (isset($atur['jenis_kelamin']) && $atur['jenis_kelamin'] !== null) {
                if ($konteks->jenisKelaminPasien === null) {
                    $pelanggaran[] = 'syarat jenis kelamin tidak dapat dipastikan karena data jenis kelamin pasien tidak dikenal';
                } elseif ($konteks->jenisKelaminPasien !== $atur['jenis_kelamin']) {
                    $pelanggaran[] = sprintf(
                        'hanya untuk pasien %s sedangkan pasien ini %s',
                        $atur['jenis_kelamin'] === 'L' ? 'laki-laki' : 'perempuan',
                        $konteks->jenisKelaminPasien === 'L' ? 'laki-laki' : 'perempuan',
                    );
                }
            }

            if (isset($atur['dimensi']) && $atur['dimensi'] === 'usia') {
                if ($konteks->usiaPasien === null) {
                    $pelanggaran[] = 'rentang usia tidak dapat dipastikan karena usia pasien tidak dikenal';
                } elseif (isset($atur['usia_min']) && $konteks->usiaPasien < $atur['usia_min']) {
                    $pelanggaran[] = sprintf('minimal usia %d tahun saat pasien %d tahun', $atur['usia_min'], $konteks->usiaPasien);
                } elseif (isset($atur['usia_max']) && $konteks->usiaPasien > $atur['usia_max']) {
                    $pelanggaran[] = sprintf('usia maksimum %d tahun saat pasien %d tahun', $atur['usia_max'], $konteks->usiaPasien);
                }
            }

            if ($pelanggaran === []) {
                continue;
            }

            $temuan[] = new TemuanKeselamatan(
                PelanggaranKeselamatan::RestriksiDimensi,
                $item->nama.': '.implode('; ', $pelanggaran).'.',
                [
                    'item_id' => $item->id,
                    'kode_barang' => $item->kodeBarang,
                    'nama' => $item->nama,
                    'pelanggaran' => $pelanggaran,
                ],
            );
        }

        return $temuan;
    }

    /**
     * Jumlah yang diminta tidak boleh melebihi sisa layanan.
     *
     * @return list<TemuanKeselamatan>
     */
    private function periksaSisaLayanan(KonteksGerbang $konteks): array
    {
        $temuan = [];

        foreach ($konteks->items as $item) {
            if ($item->sisaLayanan === null || $item->qty <= $item->sisaLayanan) {
                continue;
            }

            $temuan[] = new TemuanKeselamatan(
                PelanggaranKeselamatan::QtySisaLayanan,
                sprintf(
                    '%s diminta %s sedangkan sisa layanan hanya %s.',
                    $item->nama,
                    $item->qtyTerformat(),
                    $this->format($item->sisaLayanan),
                ),
                [
                    'item_id' => $item->id,
                    'nama' => $item->nama,
                    'diminta' => $item->qty,
                    'sisa_layanan' => $item->sisaLayanan,
                ],
            );
        }

        return $temuan;
    }

    /**
     * Asal resep harus dikenal sistem.
     *
     * @return list<TemuanKeselamatan>
     */
    private function periksaAsalResep(KonteksGerbang $konteks): array
    {
        $temuan = [];

        foreach ($konteks->items as $item) {
            if ($item->asalResep !== null && in_array($item->asalResep, $konteks->asalResepSah, true)) {
                continue;
            }

            $temuan[] = new TemuanKeselamatan(
                PelanggaranKeselamatan::AsalResep,
                sprintf(
                    'Asal resep %s pada %s tidak dikenali instalasi ini.',
                    $item->asalResep === null || $item->asalResep === '' ? '(kosong)' : $item->asalResep,
                    $item->nama,
                ),
                [
                    'item_id' => $item->id,
                    'nama' => $item->nama,
                    'asal_resep' => $item->asalResep,
                ],
            );
        }

        return $temuan;
    }

    private function format(float $nilai): string
    {
        $teks = number_format($nilai, 4, '.', '');

        return str_contains($teks, '.') ? rtrim(rtrim($teks, '0'), '.') : $teks;
    }

    /**
     * @param  list<int>  $hari
     */
    private function formatHari(array $hari): string
    {
        return implode(', ', array_map($this->namaHari(...), $hari));
    }

    private function namaHari(int $hari): string
    {
        return PelanggaranKeselamatan::namaHari()[$hari] ?? "hari #{$hari}";
    }
}
