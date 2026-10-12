<?php

namespace App\Services\Pendaftaran;

use App\Exceptions\PelanggaranKeselamatanException;
use App\Models\Apotek\Resep;
use App\Models\Apotek\RestriksiHariObat;
use App\Models\Apotek\RestriksiVariabelObat;
use App\Models\Apotek\StokMutasi;
use App\Models\Module\Pemdaftaran\Pendaftaran;
use App\Services\Apotek\GerbangKeselamatan;
use App\Services\Apotek\HasilGerbang;
use App\Services\Apotek\KonteksGerbang;
use App\Services\Apotek\PencatatBypass;
use App\Services\Apotek\PengurangStokApotek;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Finalisasi kunjungan.
 *
 * Pada SIMGOS, finalisasi kunjungan adalah titik seluruh aturan keselamatan obat
 * ditegakkan: enam validasi dijalankan dan kunjungan ditolak dengan ApiProblem(405)
 * bila salah satunya dilanggar. Apps Klinik meniru hal itu dengan gerbang
 * keselamatan yang sudah diuji terpisah.
 *
 * Perbedaan dari SIMGOS: bypass tidak berhak lepas dari jejak. Setiap aturan yang
 * dilewati wajib tercatat beserta petugas dan alasannya.
 */
final class FinalisasiKunjungan
{
    public function __construct(
        private readonly GerbangKeselamatan $gerbang,
        private readonly PencatatBypass $pencatat,
        private readonly PengurangStokApotek $pengurang,
    ) {}

    /**
     * Periksa kunjungan tanpa mengubah apa pun.
     *
     * Dipakai layar konfirmasi agar petugas melihat seluruh temuan sekaligus.
     */
    public function periksa(Pendaftaran $pendaftaran): HasilGerbang
    {
        return $this->gerbang->periksa($this->konteks($pendaftaran));
    }

    /**
     * Finalkan kunjungan.
     *
     * @param  list<int>  $temuanBypass
     * @return array{hasil: HasilGerbang, stok: list<StokMutasi>}
     *
     * @throws PelanggaranKeselamatanException
     */
    public function finalkan(
        Pendaftaran $pendaftaran,
        ?int $petugas,
        array $temuanBypass = [],
        ?string $catatanBypass = null,
    ): array {
        if ($pendaftaran->final_hasil) {
            throw PelanggaranKeselamatanException::sudahFinal();
        }

        if ($temuanBypass !== [] && trim((string) $catatanBypass) === '') {
            throw PelanggaranKeselamatanException::alasanKosong();
        }

        $konteks = $this->konteks($pendaftaran);

        $hasil = $this->gerbang->pastikanLolos($konteks, $temuanBypass, $catatanBypass);

        return DB::transaction(function () use ($pendaftaran, $petugas, $hasil, $catatanBypass, $konteks): array {
            if ($hasil->adaBypass()) {
                $this->pencatat->catat($hasil, 'pendaftaran:'.$pendaftaran->id, (string) $catatanBypass, $petugas);
            }

            // Stok dipotong saat finalisasi, bukan saat resep diverifikasi, karena
            // finalisasi adalah titik episode benar-benar berakhir.
            $stok = $this->pengurang->kurangi(
                $this->kebutuhanStok($konteks),
                'pendaftaran',
                (int) $pendaftaran->id,
                'pendaftaran:'.$pendaftaran->id,
                $petugas,
            );

            $pendaftaran->update([
                'final_hasil' => true,
                'final_hasil_oleh' => $petugas,
                'final_hasil_tanggal' => now(),
            ]);

            return ['hasil' => $hasil, 'stok' => $stok];
        });
    }

    /**
     * Batalkan finalisasi.
     *
     * SIMGOS memisahkan kode hak 110901 (final) dan 110902 (batal final). Apps
     * Klinik memakai izin tersendiri; yang dituntut di sini hanya keabsahan
     * status, izinnya dicek di controller.
     */
    public function batalFinalkan(Pendaftaran $pendaftaran, ?int $petugas, string $alasan): array
    {
        if (! $pendaftaran->final_hasil) {
            throw PelanggaranKeselamatanException::belumFinal();
        }

        if (trim($alasan) === '') {
            throw PelanggaranKeselamatanException::alasanKosong();
        }

        return DB::transaction(function () use ($pendaftaran, $petugas, $alasan): array {
            // Stok yang dipotong saat finalisasi dikembalikan agar tidak berkurang
            // untuk obat yang tidak lagi diberikan.
            $stok = $this->kembalikanStok($pendaftaran, $petugas, $alasan);

            $pendaftaran->update([
                'final_hasil' => false,
                'final_hasil_oleh' => $petugas,
                'final_hasil_tanggal' => now(),
            ]);

            return ['hasil' => null, 'stok' => $stok];
        });
    }

    /**
     * @return array<string, float>
     */
    private function kebutuhanStok(KonteksGerbang $konteks): array
    {
        $kebutuhan = [];

        foreach ($konteks->items as $item) {
            if ($item->kodeBarang === '') {
                continue;
            }

            $kebutuhan[$item->kodeBarang] = ($kebutuhan[$item->kodeBarang] ?? 0.0) + $item->qty;
        }

        return $kebutuhan;
    }

    /**
     * @return list<StokMutasi>
     */
    private function kembalikanStok(Pendaftaran $pendaftaran, ?int $petugas, string $alasan): array
    {
        $mutasi = StokMutasi::query()
            ->where('referensi_tipe', 'pendaftaran')
            ->where('referensi_id', $pendaftaran->id)
            ->where('tipe', 'keluar')
            ->whereNull('dibalik_oleh')
            ->orderBy('id')
            ->get();

        if ($mutasi->isEmpty()) {
            return [];
        }

        $dikembalikan = [];

        foreach ($mutasi as $baris) {
            $sebelum = (float) DB::table('stok_apoteks')
                ->where('kode_obat', $baris->kode_obat)
                ->where('expired', $baris->expired)
                ->value(DB::raw('CAST(qty AS DECIMAL(12,4))'));

            if ($sebelum === null) {
                continue;
            }

            $sesudah = $sebelum + (float) $baris->qty;

            DB::table('stok_apoteks')
                ->where('kode_obat', $baris->kode_obat)
                ->where('expired', $baris->expired)
                ->update(['qty' => number_format($sesudah, 4, '.', ''), 'updated_at' => now()]);

            $pembalikan = StokMutasi::create([
                'kode_obat' => $baris->kode_obat,
                'batch' => $baris->batch,
                'expired' => $baris->expired,
                'tipe' => 'penyesuaian',
                'qty' => (float) $baris->qty,
                'satuan' => $baris->satuan,
                'qty_sebelum' => $sebelum,
                'qty_sesudah' => $sesudah,
                'referensi_tipe' => 'pendaftaran',
                'referensi_id' => $pendaftaran->id,
                'referensi_ref' => 'pendaftaran:'.$pendaftaran->id,
                'catatan' => $alasan,
                'user_input' => $petugas,
            ]);

            $baris->update(['dibalik_oleh' => $pembalikan->id]);

            $dikembalikan[] = $pembalikan;
        }

        return $dikembalikan;
    }

    /**
     * Bangun konteks gerbang dari kunjungan.
     *
     * Baris resep diambil dari domain apotek yang memakai kode barang, bukan dari
     * tabel SOAP lama yang hanya menyimpan nama teks tanpa kode.
     */
    private function konteks(Pendaftaran $pendaftaran): KonteksGerbang
    {
        $reseps = Resep::query()
            ->with('items')
            ->where('pendaftaran_id', $pendaftaran->id)
            ->get();

        $items = [];

        foreach ($reseps as $resep) {
            foreach ($resep->items as $baris) {
                $items[] = $baris->keItemResep();
            }
        }

        $kodeBarang = collect($items)->pluck('kodeBarang')->filter()->unique()->values();

        return new KonteksGerbang(
            // Tanggal pada tabel lama berupa string, bukan kolom datetime yang
            // di-cast, sehingga harus diurai secara eksplisit.
            tanggalTindakan: CarbonImmutable::parse($pendaftaran->tanggal_kujungan),
            tanggalPulang: $pendaftaran->tanggal_pulang === null
                ? null
                : CarbonImmutable::parse($pendaftaran->tanggal_pulang),
            items: $items,
            stok: $this->stok($kodeBarang),
            restriksiHari: $this->restriksiHari($kodeBarang),
            restriksiVariabel: $this->restriksiVariabel($kodeBarang),
            formulariumResep: $reseps->max('formularium') ?? 3,
            diagnosis: $this->diagnosis($pendaftaran),
            dpjp: $this->dpjp($pendaftaran),
        );
    }

    /**
     * @return array<string, float>
     */
    private function stok(Collection $kodeBarang): array
    {
        if ($kodeBarang->isEmpty()) {
            return [];
        }

        return DB::table('stok_apoteks')
            ->selectRaw('kode_obat, SUM(CAST(qty AS DECIMAL(12,4))) as total')
            ->whereIn('kode_obat', $kodeBarang->all())
            ->groupBy('kode_obat')
            ->get()
            ->mapWithKeys(fn ($b): array => [(string) $b->kode_obat => (float) $b->total])
            ->all();
    }

    /**
     * @return array<string, list<int>>
     */
    private function restriksiHari(Collection $kodeBarang): array
    {
        if ($kodeBarang->isEmpty()) {
            return [];
        }

        return RestriksiHariObat::query()
            ->where('aktif', true)
            ->whereIn('kode_barang', $kodeBarang->all())
            ->get()
            ->groupBy('kode_barang')
            ->map(fn ($b): array => $b->pluck('hari')->map(fn ($h): int => (int) $h)->values()->all())
            ->all();
    }

    /**
     * @return array<string, array{formularium?: int, diagnosis?: list<string>, dpjp?: list<string>}>
     */
    private function restriksiVariabel(Collection $kodeBarang): array
    {
        if ($kodeBarang->isEmpty()) {
            return [];
        }

        return RestriksiVariabelObat::query()
            ->where('aktif', true)
            ->whereIn('kode_barang', $kodeBarang->all())
            ->get()
            ->mapWithKeys(fn ($m): array => [$m->kode_barang => $m->sebagaiSyarat()])
            ->filter(fn ($s): bool => $s !== [])
            ->all();
    }

    /**
     * @return list<string>
     */
    private function diagnosis(Pendaftaran $pendaftaran): array
    {
        return DB::table('pelayanan_soap_dokter_icds')
            ->where('no_rawat', $pendaftaran->nomor_register)
            ->whereNotNull('kode_icd10')
            ->distinct()
            ->pluck('kode_icd10')
            ->map(fn ($k): string => (string) $k)
            ->values()
            ->all();
    }

    /**
     * @return list<string>
     */
    private function dpjp(Pendaftaran $pendaftaran): array
    {
        $kode = DB::table('dokters')->where('id', $pendaftaran->dokter_id)->value('kode');

        return $kode === null ? [] : [(string) $kode];
    }
}
