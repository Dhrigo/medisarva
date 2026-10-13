<?php

namespace App\Services\Bridging;

use App\Models\Bridging\KesehatanBridging;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/**
 * Watcher kesehatan bridging (pola Omega http_bridging_watcher).
 *
 * Sekali jalan memeriksa konektivitas tiap sistem terkonfigurasi dengan
 * satu request GET ringan (tanpa auth, tanpa menulis data). Hasil disimpan
 * sebagai baris baru agar halaman Jejak bisa menampilkan status terakhir
 * sekaligus riwayat. Sistem tanpa URL tercatat sebagai belum_dikonfigurasi
 * tanpa menyentuh jaringan.
 */
final class PemantauKesehatan
{
    /**
     * @return array<string, mixed> daftar sistem beserta hasil per sistem
     */
    public function periksaSemua(): array
    {
        $target = $this->daftarTarget();
        $hasil = [];

        foreach ($target as $sistem => $url) {
            if ($sistem === 'lis') {
                $hasil[$sistem] = $this->periksaLis();

                continue;
            }

            if ($url === null) {
                $hasil[$sistem] = $this->catat($sistem, null, 'belum_dikonfigurasi', null, null, 'URL belum diisi di konfigurasi.');

                continue;
            }

            $hasil[$sistem] = $this->periksaSatu($sistem, $url);
        }

        return $hasil;
    }

    /**
     * LIS tidak punya endpoint HTTP publik — kesehatannya = ada vendor aktif.
     *
     * @return array<string, mixed>
     */
    private function periksaLis(): array
    {
        $aktif = DB::table('lis_vendors')->where('aktif', true)->count();

        if ($aktif > 0) {
            return $this->catat('lis', null, 'terhubung', null, null, "$aktif vendor aktif.");
        }

        return $this->catat('lis', null, 'belum_dikonfigurasi', null, null, 'Belum ada vendor LIS aktif.');
    }

    /**
     * @return array<string, string|null> sistem => url (null bila belum dikonfigurasi)
     */
    public function daftarTarget(): array
    {
        $kemkes = [];
        foreach (['sirs', 'siranap', 'sitb', 'sisrute', 'rsonline'] as $kunci) {
            $url = config("services.kemkes.$kunci.url");
            $kemkes["kemkes_$kunci"] = filled($url) ? (string) $url : null;
        }

        return array_merge([
            'satusehat' => $this->urlAtauNull(config('services.satu_sehat.url')),
            'bpjs' => $this->urlAtauNull(config('services.bpjs.url')),
            'idrg' => $this->urlAtauNull(config('services.inacbg.url')),
            'lis' => null,
        ], $kemkes);
    }

    /**
     * Status terakhir tiap sistem (satu baris terbaru per sistem).
     *
     * @return array<string, array<string, mixed>>
     */
    public function statusTerakhir(): array
    {
        $terakhir = KesehatanBridging::query()
            ->select('sistem', DB::raw('MAX(id) as id_maks'))
            ->groupBy('sistem')
            ->pluck('id_maks');

        return KesehatanBridging::query()
            ->whereIn('id', $terakhir)
            ->get()
            ->mapWithKeys(fn (KesehatanBridging $baris) => [$baris->sistem => [
                'status' => $baris->status,
                'kode_http' => $baris->kode_http,
                'latency_ms' => $baris->latency_ms,
                'pesan' => $baris->pesan,
                'diperiksa_pada' => $baris->diperiksa_pada?->format('d-m-Y H:i'),
            ]])
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function periksaSatu(string $sistem, string $url): array
    {
        $mulai = microtime(true);

        try {
            $respons = Http::acceptJson()->timeout(10)->get(rtrim($url, '/').'/');
            $latensi = (int) ((microtime(true) - $mulai) * 1000);

            return $this->catat($sistem, $url, 'terhubung', $respons->status(), $latensi, 'Host menjawab HTTP '.$respons->status().'.');
        } catch (\Throwable $gagal) {
            $latensi = (int) ((microtime(true) - $mulai) * 1000);

            return $this->catat($sistem, $url, 'terputus', null, $latensi, substr($gagal->getMessage(), 0, 200));
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function catat(string $sistem, ?string $url, string $status, ?int $kode, ?int $latensi, ?string $pesan): array
    {
        $baris = KesehatanBridging::create([
            'sistem' => $sistem,
            'endpoint' => $url,
            'status' => $status,
            'kode_http' => $kode,
            'latency_ms' => $latensi,
            'pesan' => $pesan,
            'diperiksa_pada' => now(),
        ]);

        return [
            'id' => $baris->id,
            'sistem' => $sistem,
            'status' => $status,
            'kode_http' => $kode,
            'latency_ms' => $latensi,
            'pesan' => $pesan,
        ];
    }

    private function urlAtauNull(mixed $nilai): ?string
    {
        return filled($nilai) ? (string) $nilai : null;
    }
}
