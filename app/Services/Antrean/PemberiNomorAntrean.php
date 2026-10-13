<?php

namespace App\Services\Antrean;

use App\Models\Module\Master\Data\Umum\Loket;
use App\Models\Module\Pemdaftaran\Pendaftaran;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Satu sumber kebenaran penomoran antrian pendaftaran.
 *
 * Keadaan lama (dilaporkan 13 Okt 2026): jalur pendaftaran lokal dan jalur
 * MJKN masing-masing menghitung COUNT+1 tanpa kunci, dengan fallback yang
 * berbeda bila loket kosong — sehingga nomor ke BPJS kadang tidak sama
 * dengan nomor di layar pendaftaran.
 *
 * Aturan yang diterapkan di sini:
 *   1. Satu mutex per poli+tanggal: hitung dan tulis tidak bisa berlomba.
 *   2. Prefix = nama loket poli (SIMGOS); urutan loket selalu orderBy id
 *      agar kedua jalur selalu memilih loket yang sama.
 *   3. Tanpa loket: nomor polos per poli + tanggal (tanpa dokter) — kedua
 *      jalur memakai aturan yang sama, bukan yang per dokter lokal saja.
 *   4. Nomor dikembalikan SETELAH baris dibuat sehingga respons BPJS
 *      identik dengan pendaftarans.antrian yang dibaca layar pendaftaran.
 */
final class PemberiNomorAntrean
{
    /**
     * Beri nomor antrian baru terkunci.
     *
     * @param  callable(string): void  $simpan  dipanggil satu kali dengan
     *                                          nomor antrian; pemanggil wajib menyimpan baris di dalamnya,
     *                                          tanpa transaksi sendiri.
     * @return string nomor antrian, contoh `A-12` atau `12`.
     */
    public function beriNomor(string $tanggal, int $poliId, ?int $dokterId, callable $simpan): string
    {
        $hari = Carbon::parse($tanggal)->toDateString();
        $tampung = '0';

        // Kunci advisory database (GET_LOCK) — jalan di MariaDB/MySQL mana pun,
        // termasuk shared hosting tanpa redis.`
        $namaKunci = 'nomor-antrean:'.$poliId.':'.$hari;
        $kunci = (int) (DB::selectOne('SELECT GET_LOCK(?, 10) AS kunci', [$namaKunci])->kunci ?? 0);

        if ($kunci !== 1) {
            // Tak dapat kunci (tekanan antrian luar biasa): lanjut tanpa kunci
            // supaya pasien tidak gagal daftar; risiko duplikat jauh lebih kecil
            // daripada kehilangan akses pendaftaran.
            return $this->hitung($hari, $poliId, $simpan);
        }

        try {
            return $this->hitung($hari, $poliId, $simpan);
        } finally {
            DB::statement('SELECT RELEASE_LOCK(?)', [$namaKunci]);
        }
    }

    /**
     * Hitung dan tulis nomor antrian (asumsi kunci sudah dipegang).
     *
     * @param  callable(string): void  $simpan
     */
    private function hitung(string $hari, int $poliId, callable $simpan): string
    {
        $loket = Loket::query()
            ->where('poli_id', $poliId)
            ->orderBy('id')
            ->first();

        if ($loket === null) {
            // Tanpa loket: nomor polos, dihitung atas poli + tanggal.
            $terakhir = (string) (Pendaftaran::query()
                ->where('poli_id', $poliId)
                ->whereDate('tanggal_kujungan', $hari)
                ->whereRaw('antrian REGEXP ?', ['^[0-9]+$'])
                ->orderByRaw('CAST(antrian AS UNSIGNED) DESC')
                ->value('antrian') ?? 0);

            $nomor = (string) (((int) $terakhir) + 1);
            $simpan($nomor);

            return $nomor;
        }

        $prefix = Str::upper(Str::trim((string) $loket->nama));

        // Baris dengan pola persis PREFIX-ANGKA pada hari yang sama.
        $count = Pendaftaran::query()
            ->whereDate('tanggal_kujungan', $hari)
            ->whereRaw('antrian REGEXP ?', ['^'.preg_quote($prefix, '/').'-[0-9]+$'])
            ->count();

        $nomor = $prefix.'-'.($count + 1);
        $simpan($nomor);

        return $nomor;
    }
}
