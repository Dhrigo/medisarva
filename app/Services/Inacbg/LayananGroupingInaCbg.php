<?php

namespace App\Services\Inacbg;

use App\Exceptions\GrouperException;
use App\Models\Inacbg\Grouping;
use App\Models\Pembayaran\Tagihan;
use Illuminate\Support\Facades\DB;

/**
 * Mesin grouping INA-CBG (bukan iDRG; tipe 1).
 *
 * Semantik yang terverifikasi dari SP `pembayaran.prosesPerhitunganBPJSMode1`
 * (N-55): bandingkan total tagihan dengan tarif kelas hak; bila pasien naik
 * kelas, tanggungan pasien = selisih kenaikan (tarif kelas naik - tarif hak)
 * ditambah kelebihan biaya atas tarif kelas naik; topup menambah tagihannya.
 * Tanpa naik kelas: sisa = max(0, total - tarif hak).
 *
 * Pemilih katalog: kode CBG + regional + kelas + jenis pelayanan.
 */
final class LayananGroupingInaCbg
{
    /**
     * Regional efektif: dari opsi, atau konfigurasi aplikasi.
     *
     * @param  array{kelas_hak?: int|null, kelas_naik?: int|null, topup?: float, regional?: string|null}  $opsi
     */
    public function kelompokkan(Tagihan $tagihan, string $kode, int $kelasRawat, int $jenisPelayanan, ?string $regional = null, ?int $oleh = null, ?int $kelasNaik = null, float $topup = 0.0, ?int $kelasHak = null): Grouping
    {
        if (! $tagihan->terkunci) {
            throw GrouperException::tagihanHarusTerkunci();
        }

        if (! in_array($kelasRawat, [1, 2, 3], true)) {
            throw GrouperException::kelasTidakValid();
        }

        if (! in_array($jenisPelayanan, [1, 2], true)) {
            throw GrouperException::jenisTidakValid();
        }

        if ($kelasNaik !== null && ! in_array($kelasNaik, [1, 2, 3], true)) {
            throw GrouperException::kelasTidakValid();
        }

        if ($kelasNaik !== null && $kelasNaik === ($kelasHak ?? $kelasRawat)) {
            throw GrouperException::kelasTidakValid();
        }

        return DB::transaction(function () use ($tagihan, $kode, $kelasRawat, $jenisPelayanan, $regional, $oleh, $kelasNaik, $topup, $kelasHak): Grouping {
            $pendaftaran = $tagihan->pendaftarans()->first();

            if ($pendaftaran === null) {
                throw GrouperException::tanpaKunjungan();
            }

            $komponen = [];

            foreach ($tagihan->komponens()->get() as $isi) {
                $komponen[$isi->kategori] = (float) $isi->total;
            }

            if ($komponen === []) {
                throw GrouperException::komponenKosong();
            }

            $total = array_sum($komponen);

            $regionalSeluruh = $regional ?? (string) config('bpjs.regional', env('BPJS_REGIONAL', '5'));
            $regionalSeluruh = trim((string) $regionalSeluruh);

            if ($regionalSeluruh === '') {
                $regionalSeluruh = '5';
            }

            $tarifHak = $this->tarifKatalog($kode, $regionalSeluruh, $kelasHak ?? $kelasRawat, $jenisPelayanan);

            if ($kelasNaik !== null) {
                $tarifNaik = $this->tarifKatalog($kode, $regionalSeluruh, $kelasNaik, $jenisPelayanan);

                // Tanggungan naik kelas: selisih kenaikan + kelebihan atas
                // tarif kelas naik (atowana tak bervats).
                $sisa = max(0.0, $tarifNaik - $tarifHak) + max(0.0, $total - $tarifNaik);
            } else {
                $sisa = max(0.0, $total - $tarifHak);
            }

            $sisa += $topup;

            return Grouping::query()->updateOrCreate([
                'pendaftaran_id' => $pendaftaran->id,
                'inacbg' => $kode,
                'kelas_rawat' => $kelasRawat,
                'jenis_pelayanan' => $jenisPelayanan,
            ], [
                'pembayaran_tagihan_id' => $tagihan->id,
                'regional' => $regionalSeluruh,
                'kelas_hak' => $kelasHak ?? $kelasRawat,
                'tarif_inacbg' => $kelasNaik !== null ? $tarifNaik : $tarifHak,
                'tarif_hak' => $tarifHak,
                'total_tagihan' => $total,
                'sisa_pasien' => $sisa,
                'topup' => $topup,
                'komponen' => $komponen,
                'status' => 'selesai',
                'grouping_oleh' => $oleh,
            ]);
        });
    }

    /**
     * Tarif dari katalog; galat bernama bila kombinasi tidak ada.
     */
    private function tarifKatalog(string $kode, string $regional, int $kelas, int $jenis): float
    {
        $baris = DB::table('inacbg_tarifs')
            ->where('inacbg', $kode)
            ->where('regional', $regional)
            ->where('kelas_rawat', $kelas)
            ->where('jenis_pelayanan', $jenis)
            ->first();

        if ($baris === null) {
            throw GrouperException::kodeTidakAda($kode, $regional, $kelas, $jenis);
        }

        return (float) $baris->tarif;
    }
}
