<?php

namespace App\Services\Kemkes;

use App\Models\Kemkes\KemkesSinkron;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Mesin sinkronisasi resource FHIR R4 ke Satu Sehat (N-70).
 *
 * Meniru mekanisme refId + statusRequest kemkes-ihs SIMGOS yang idempoten.
 * Aturan hasil (terverifikasi dari analisis N-70 dengan perbaikan):
 * - 200/201 -> selesai, ref_id disimpan;
 * - 409   -> selesai (resource milik pemegang sudah ada);
 * - 400   -> gagal permanen (perbaikan data, bukan diulang seperti SIMGOS);
 * - lainnya -> tetap menunggu (diulang pada putaran berikut).
 */
final class LayananSinkronSatuSehat
{
    public const KODE_SELESAI = [200, 201];

    public const KODE_GAGAL_PERMANEN = [400];

    public const KODE_DUA_PEMEGANG = [409];

    public function __construct(private TransportSatuSehat $transport) {}

    /**
     * Entri antrean idempoten untuk resource lokal.
     *
     * @param  array<string, mixed>  $payload
     */
    public function antri(string $resource, string $kunciLokal, array $payload): KemkesSinkron
    {
        $existing = KemkesSinkron::query()
            ->where('resource', $resource)
            ->where('kunci_lokal', $kunciLokal)
            ->first();

        if ($existing !== null && $existing->status_request !== KemkesSinkron::STATUS_MENUNGGU) {
            return $existing;
        }

        return KemkesSinkron::query()->updateOrCreate([
            'resource' => $resource,
            'kunci_lokal' => $kunciLokal,
        ], [
            'payload' => $payload,
        ])->fresh() ?? $existing;
    }

    /**
     * Kirim satu entri antrean. Idempoten: entri yang sudah selesai tidak
     * dikirim ulang, dan dua pemanggilan bersamaan dilindungi kunci baris.
     */
    public function kirim(KemkesSinkron $entri): KemkesSinkron
    {
        if ($entri->status_request !== KemkesSinkron::STATUS_MENUNGGU) {
            return $entri;
        }

        return DB::transaction(function () use ($entri): KemkesSinkron {
            $terkunci = KemkesSinkron::query()
                ->whereKey($entri->id)
                ->lockForUpdate()
                ->first();

            if ($terkunci->status_request !== KemkesSinkron::STATUS_MENUNGGU) {
                return $terkunci;
            }

            // Payload konstruksi murni memakai token PATIENT-REF:/ENCOUNTER-REF:
            // untuk referensi antar-resource. Ganti dengan ref_id antrean yang
            // sudah selesai; bila ada token yang belum terpecah, antrean menunggu
            // (resource dependennya belum terkirim).
            [$payload, $bertahan] = $this->pecahkanReferensi((array) $terkunci->payload);

            if ($bertahan) {
                return $terkunci;
            }

            $hasil = $this->transport->kirim($terkunci->resource, $payload);

            $kode = (int) ($hasil['kod_http'] ?? 0);

            $status = match (true) {
                in_array($kode, self::KODE_SELESAI, true),
                in_array($kode, self::KODE_DUA_PEMEGANG, true) => KemkesSinkron::STATUS_SELESAI,
                in_array($kode, self::KODE_GAGAL_PERMANEN, true) => KemkesSinkron::STATUS_GAGAL_PERMANEN,
                default => KemkesSinkron::STATUS_MENUNGGU,
            };

            $refId = $terkunci->ref_id
                ?? ($hasil['isi']['id'] ?? ($hasil['isi']['ref_id'] ?? null));

            $terkunci->update([
                'ref_id' => $refId !== null ? (string) $refId : null,
                'status_request' => $status,
                'respons' => $hasil['isi'],
                'kode_http' => $kode,
                'kirim_pada' => now(),
                'percobaan' => $terkunci->percobaan + 1,
            ]);

            return $terkunci;
        });
    }

    /**
     * Antrean yang masih menunggu dikirim.
     *
     * @return Collection<int, KemkesSinkron>
     */
    public function antreanTertunda(string $sumber): Collection
    {
        return KemkesSinkron::query()
            ->where('resource', $sumber)
            ->where('status_request', KemkesSinkron::STATUS_MENUNGGU)
            ->orderBy('id')
            ->get();
    }

    /**
     * Ganti token referensi antar-resource dengan ref_id selesai.
     *
     * @param  array<string, mixed>  $payload
     * @return array{0: array<string, mixed>, 1: bool} payload bersih + penanda token yang belum terpecah
     */
    private function pecahkanReferensi(array $payload): array
    {
        $bertahan = false;

        $pecah = function ($isi) use (&$bertahan, &$pecah): mixed {
            if (is_array($isi)) {
                $keluar = [];

                foreach ($isi as $k => $v) {
                    $keluar[$k] = $pecah($v);
                }

                return $keluar;
            }

            if (is_string($isi) && str_starts_with($isi, 'PATIENT-REF:')) {
                $kunci = substr($isi, strlen('PATIENT-REF:'));
                $ref = $this->refIdTerkirim('patient', $kunci);

                if ($ref === null) {
                    $bertahan = true;

                    return $isi;
                }

                return 'Patient/'.$ref;
            }

            if (is_string($isi) && str_starts_with($isi, 'ENCOUNTER-REF:')) {
                $kunci = substr($isi, strlen('ENCOUNTER-REF:'));
                $ref = $this->refIdTerkirim('encounter', $kunci);

                if ($ref === null) {
                    $bertahan = true;

                    return $isi;
                }

                return 'Encounter/'.$ref;
            }

            return $isi;
        };

        foreach ($payload as $kunci => $nilai) {
            $payload[$kunci] = $pecah($nilai);
        }

        return [$payload, $bertahan];
    }

    /**
     * ref_id publik: antrean yang sudah berhasil dikirim untuk resource + kunci.
     */
    public function refTerkirim(string $resource, string $kunciLokal): ?string
    {
        return $this->refIdTerkirim($resource, $kunciLokal);
    }

    /**
     * ref_id dari antrean yang sudah berhasil untuk resource + kunci.
     */
    private function refIdTerkirim(string $resource, string $kunciLokal): ?string
    {
        return KemkesSinkron::query()
            ->where('resource', $resource)
            ->where('kunci_lokal', $kunciLokal)
            ->where('status_request', KemkesSinkron::STATUS_SELESAI)
            ->value('ref_id');
    }
}
