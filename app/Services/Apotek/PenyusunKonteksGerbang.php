<?php

namespace App\Services\Apotek;

use App\Models\Apotek\Resep;
use App\Models\Apotek\RestriksiHariObat;
use App\Models\Apotek\RestriksiVariabelObat;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Merangkai {@see KonteksGerbang} dari data instalasi.
 *
 * Adapter ini satu-satunya bagian yang mengenal tabel. Dengan begitu aturan
 * keselamatan tetap murni dan dapat diuji tanpa database.
 */
final class PenyusunKonteksGerbang
{
    /**
     * Bangun konteks untuk satu resep beserta seluruh master yang relevan.
     */
    public function untukResep(Resep $resep, ?CarbonImmutable $tanggalPulang = null): KonteksGerbang
    {
        $items = $resep->items()->get();
        $kodeBarang = $items->pluck('kode_barang')->filter()->unique()->values();

        return new KonteksGerbang(
            tanggalTindakan: CarbonImmutable::instance($resep->tanggal),
            tanggalPulang: $tanggalPulang,
            items: $items->map(fn ($item) => $item->keItemResep())->all(),
            stok: $this->stok($kodeBarang),
            restriksiHari: $this->restriksiHari($kodeBarang),
            restriksiVariabel: $this->restriksiVariabel($kodeBarang),
            formulariumResep: (int) $resep->formularium,
            diagnosis: $this->diagnosis($resep),
            dpjp: $this->dpjp($resep),
            asalResepSah: $this->asalResepSah(),
            usiaPasien: $this->usiaPasien($resep),
            jenisKelaminPasien: $this->jenisKelaminPasien($resep),
            restriksiDimensi: $this->restriksiDimensi($kodeBarang),
        );
    }

    /**
     * Stok tersedia per kode barang.
     *
     * Tabel `stok_apoteks` menyimpan qty sebagai varchar, sehingga harus
     * dikonversi ke angka sebelum dijumlahkan. Barang yang tidak muncul berarti
     * stok tidak tercatat, dan gerbang akan menandainya sebagai pelanggaran
     * alih-alih mengasumsikan stok cukup.
     *
     * @param  Collection<int, string>  $kodeBarang
     * @return array<string, float>
     */
    private function stok(Collection $kodeBarang): array
    {
        if ($kodeBarang->isEmpty()) {
            return [];
        }

        $baris = DB::table('stok_apoteks')
            ->selectRaw('kode_obat, SUM(CAST(qty AS DECIMAL(12,4))) as total')
            ->whereIn('kode_obat', $kodeBarang->all())
            ->groupBy('kode_obat')
            ->get();

        return $baris->mapWithKeys(fn ($b): array => [
            (string) $b->kode_obat => (float) $b->total,
        ])->all();
    }

    /**
     * @param  Collection<int, string>  $kodeBarang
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
            ->map(fn (Collection $baris): array => $baris->pluck('hari')->map(fn ($h): int => (int) $h)->values()->all())
            ->all();
    }

    /**
     * @param  Collection<int, string>  $kodeBarang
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
            ->mapWithKeys(fn (RestriksiVariabelObat $m): array => [$m->kode_barang => $m->sebagaiSyarat()])
            ->filter(fn (array $syarat): bool => $syarat !== [])
            ->all();
    }

    /**
     * Kode diagnosis pada episode.
     *
     * Tabel SOAP menyimpan diagnosis per nomor rawat, bukan per id pendaftaran,
     * jadi keduanya perlu dicocokkan lebih dulu.
     *
     * @return list<string>
     */
    private function diagnosis(Resep $resep): array
    {
        if ($resep->pendaftaran_id === null) {
            return [];
        }

        $noRawat = DB::table('pendaftarans')
            ->where('id', $resep->pendaftaran_id)
            ->value('nomor_register');

        if ($noRawat === null) {
            return [];
        }

        return DB::table('pelayanan_soap_dokter_icds')
            ->where('no_rawat', $noRawat)
            ->whereNotNull('kode_icd10')
            ->distinct()
            ->pluck('kode_icd10')
            ->map(fn ($kode): string => (string) $kode)
            ->values()
            ->all();
    }

    /**
     * Kode dokter penanggung jawab.
     *
     * @return list<string>
     */
    private function dpjp(Resep $resep): array
    {
        if ($resep->dokter_id === null) {
            return [];
        }

        $kode = DB::table('dokters')->where('id', $resep->dokter_id)->value('kode');

        return $kode === null ? [] : [(string) $kode];
    }

    /**
     * Asal resep yang diakui instalasi ini.
     *
     * @return list<string>
     */
    private function asalResepSah(): array
    {
        $asal = config('apotek.asal_resep_sah');

        return is_array($asal) && $asal !== [] ? array_values($asal) : ['P', 'I', 'AP1'];
    }

    /**
     * Usia pasien penerima resep dalam tahun.
     */
    private function usiaPasien(Resep $resep): ?int
    {
        $tanggalLahir = DB::table('pasiens')
            ->join('pendaftarans', 'pasiens.id', '=', 'pendaftarans.pasien_id')
            ->where('pendaftarans.id', $resep->pendaftaran_id)
            ->value('pasiens.tanggal_lahir');

        if ($tanggalLahir === null) {
            return null;
        }

        return (int) CarbonImmutable::parse($tanggalLahir)->diffInYears(CarbonImmutable::instance($resep->tanggal));
    }

    /**
     * Jenis kelamin pasien: L atau P.
     */
    private function jenisKelaminPasien(Resep $resep): ?string
    {
        $jenis = DB::table('pasiens')
            ->join('pendaftarans', 'pasiens.id', '=', 'pendaftarans.pasien_id')
            ->where('pendaftarans.id', $resep->pendaftaran_id)
            ->value('pasiens.jenis_kelamin');

        return $jenis === null ? null : (string) $jenis;
    }

    /**
     * Restriksi dimensi jenis kelamin dan usia per kode barang.
     *
     * Bila satu barang memiliki lebih dari satu aturan, nilainya digabung:
     * jenis_kelamin dipilih aturan yang ada, rentang usia di Envelope antar
     * aturan (waspada minus: min diambil nilai besar, max diambil nilai besar).
     *
     * @param  Collection<int, string>  $kodeBarang
     * @return array<string, array{dimensi?: string, jenis_kelamin?: string, usia_min?: int|null, usia_max?: int|null}>
     */
    private function restriksiDimensi(Collection $kodeBarang): array
    {
        if ($kodeBarang->isEmpty()) {
            return [];
        }

        $baris = DB::table('apotek_restriksi_dimensis')
            ->where('aktif', true)
            ->whereIn('kode_barang', $kodeBarang->all())
            ->get();

        $hasil = [];

        foreach ($baris as $atur) {
            $kode = (string) $atur->kode_barang;

            if (! isset($hasil[$kode])) {
                $hasil[$kode] = ['dimensi' => (string) $atur->dimensi];
            }

            if ($atur->jenis_kelamin !== null) {
                $hasil[$kode]['jenis_kelamin'] = (string) $atur->jenis_kelamin;
            }

            if ($atur->usia_min !== null) {
                $hasil[$kode]['usia_min'] = (int) $atur->usia_min;
            }

            if ($atur->usia_max !== null) {
                $hasil[$kode]['usia_max'] = (int) $atur->usia_max;
            }
        }

        return $hasil;
    }
}
