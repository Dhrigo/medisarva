<?php

namespace App\Services\Lab;

use App\Enums\StatusOrderLab;
use App\Models\Lab\LabOrder;
use App\Models\Lab\LabOrderItem;
use App\Models\Lab\LabParameter;
use App\Models\Module\Pasien\Pasien;
use App\Models\Module\Pemdaftaran\Pendaftaran;
use App\Models\Module\SDM\Dokter;
use Illuminate\Support\Facades\DB;

/**
 * Pembuatan dan perpindahan status order laboratorium.
 *
 * Perbedaan dari SIMGOS: validasi transisi status ditegakkan di sini.
 * SIMGOS hanya menyimpan flag `STATUS` dan membiarkan klien bebas mengirim
 * nilai apa pun (lihat catatan analisis N-01).
 */
final class LayananOrderLab
{
    public function __construct(
        private readonly GeneratorNomorOrderLab $generator,
    ) {}

    /**
     * Buat order beserta item pemeriksaannya.
     *
     * @param  array{items: array<int, array{nama: string, bidang?: ?string, sub_bidang?: ?string, parameter_ids?: array<int, int>}>, cito?: bool, icd10?: ?string, catatan?: ?string, kode_ruang?: ?string}  $data
     */
    public function buat(Pendaftaran $pendaftaran, array $data, ?Dokter $dokter = null, ?int $oleh = null): LabOrder
    {
        if ($pendaftaran->pasien_id === null || $pendaftaran->pasien_id === '') {
            throw new \RuntimeException('Pendaftaran belum terhubung dengan pasien.');
        }

        if (($data['items'] ?? []) === []) {
            throw new \RuntimeException('Order laboratorium harus memiliki minimal satu pemeriksaan.');
        }

        $pasienId = $this->ambilPasienId($pendaftaran);

        return DB::transaction(function () use ($pendaftaran, $pasienId, $dokter, $oleh, $data): LabOrder {
            $order = LabOrder::create([
                'nomor' => $this->generator->buat($data['kode_ruang'] ?? null),
                'pendaftaran_id' => $pendaftaran->id,
                'pasien_id' => $pasienId,
                'dokter_id' => $dokter?->id,
                'tanggal' => now(),
                'cito' => (bool) ($data['cito'] ?? false),
                'icd10' => $data['icd10'] ?? null,
                'catatan' => $data['catatan'] ?? null,
                'status' => StatusOrderLab::DRAF,
                'dibuat_oleh' => $oleh,
            ]);

            foreach ($data['items'] as $item) {
                $parameterIds = $item['parameter_ids'] ?? [];
                $this->validasiParameter($parameterIds);

                LabOrderItem::create([
                    'lab_order_id' => $order->id,
                    'nama' => $item['nama'],
                    'bidang' => $item['bidang'] ?? null,
                    'sub_bidang' => $item['sub_bidang'] ?? null,
                    'parameter_ids' => $parameterIds,
                    'status' => 'menunggu',
                ]);
            }

            return $order;
        });
    }

    /**
     * Pindahkan status order sesuai aturan alur.
     */
    public function ubahStatus(LabOrder $order, StatusOrderLab $tujuan): LabOrder
    {
        $sekarang = $order->status;

        if (! $sekarang->bolehKe($tujuan)) {
            throw new \RuntimeException(
                "Status order tidak dapat diubah dari '{$sekarang->label()}' ke '{$tujuan->label()}'.",
            );
        }

        if ($tujuan === StatusOrderLab::SELESAI && ! $order->itemSelesai()) {
            throw new \RuntimeException('Order tidak dapat diselesaikan karena masih ada pemeriksaan yang berjalan.');
        }

        $order->update(['status' => $tujuan]);

        return $order;
    }

    /**
     * Pastikan parameter yang diminta benar-benar ada dan aktif.
     *
     * @param  array<int, int>  $parameterIds
     */
    private function validasiParameter(array $parameterIds): void
    {
        if ($parameterIds === []) {
            return;
        }

        $tersedia = LabParameter::whereIn('id', $parameterIds)
            ->where('aktif', true)
            ->count();

        if ($tersedia !== count(array_unique($parameterIds))) {
            throw new \RuntimeException('Sebagian parameter tidak ditemukan atau sedang tidak aktif.');
        }
    }

    private function ambilPasienId(Pendaftaran $pendaftaran): int
    {
        $pasien = Pasien::query()
            ->where('no_rm', $pendaftaran->pasien_id)
            ->orWhere('id', $pendaftaran->pasien_id)
            ->first();

        if ($pasien === null) {
            throw new \RuntimeException('Pasien pada pendaftaran tidak ditemukan.');
        }

        return (int) $pasien->id;
    }
}
