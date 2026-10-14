<?php

namespace App\Services\Billing;

use App\Exceptions\RawatInapException;
use App\Models\Billing\BillingGabungan;
use App\Services\RawatInap\LayananMutasi;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Penggabungan komponen billing rawat inap dan penguncian hasil.
 */
final class LayananBilling
{
    public function __construct(
        private readonly LayananMutasi $mutasi,
    ) {}

    /**
     * Gabung komponen billing satu periode perawatan.
     *
     * @param  array<string, mixed>  $data
     */
    public function gabung(array $data, ?int $oleh): BillingGabungan
    {
        $masuk = Carbon::parse((string) $data['tanggal_masuk'])->startOfDay();

        $keluarRaw = $data['tanggal_keluar'] ?? null;
        $keluar = $keluarRaw === null || $keluarRaw === ''
            ? today()->startOfDay()
            : Carbon::parse((string) $keluarRaw)->startOfDay();

        if ($keluar->lt($masuk)) {
            throw new RawatInapException('Tanggal keluar tidak boleh sebelum tanggal masuk.');
        }

        $jumlahHari = max(1, $masuk->diffInDays($keluar));

        $namaRuang = trim((string) ($data['nama_ruang'] ?? ''));
        $kelas = trim((string) ($data['kelas'] ?? ''));

        $tarifPerHari = 0.0;

        if ($namaRuang !== '' && $kelas !== '') {
            $tarif = $this->mutasi->tarifUntuk($namaRuang, $kelas);

            if ($tarif !== null) {
                $tarifPerHari = (float) $tarif->tarif_per_hari;
            }
        }

        $akomodasi = $tarifPerHari * $jumlahHari;
        $visite = (float) ($data['total_visite'] ?? 0);
        $tindakan = (float) ($data['total_tindakan'] ?? 0);
        $obat = (float) ($data['total_obat'] ?? 0);

        return DB::transaction(function () use ($data, $oleh, $masuk, $keluarRaw, $akomodasi, $visite, $tindakan, $obat): BillingGabungan {
            return BillingGabungan::create([
                'pendaftaran_id' => $data['pendaftaran_id'],
                'pasien_id' => $data['pasien_id'] ?? null,
                'tanggal_masuk' => $masuk->toDateString(),
                'tanggal_keluar' => $keluarRaw === null || $keluarRaw === '' ? null : Carbon::parse((string) $keluarRaw)->toDateString(),
                'nama_ruang' => $data['nama_ruang'] ?? null,
                'kelas' => $data['kelas'] ?? null,
                'total_akomodasi' => $akomodasi,
                'total_visite' => $visite,
                'total_tindakan' => $tindakan,
                'total_obat' => $obat,
                'total' => $akomodasi + $visite + $tindakan + $obat,
                'status' => 'draf',
                'tagihan_id' => $data['tagihan_id'] ?? null,
                'dibuat_oleh' => $oleh,
            ]);
        });
    }

    /**
     * Kunci hasil gabungan agar tidak berubah lagi.
     */
    public function kunci(BillingGabungan $billing): BillingGabungan
    {
        if ($billing->status === 'terkunci') {
            throw new RawatInapException('Billing sudah terkunci dan tidak dapat dikunci ulang.');
        }

        $billing->update(['status' => 'terkunci']);

        return $billing->refresh();
    }
}
