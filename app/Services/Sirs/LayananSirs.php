<?php

namespace App\Services\Sirs;

use App\Exceptions\RawatInapException;
use App\Models\RawatInap\TempatTidur;
use App\Models\Sirs\LaporanSirs;
use App\Models\Sirs\SirsIndikator;
use App\Services\Kemkes\TransportKemkes;
use Throwable;

/**
 * Penyusunan + antrean kirim pelaporan SIRS yang idempoten.
 *
 * Ringkasan dihitung ulang dari tabel tempat tidur ranap yang sudah ada
 * (`rawat_inap_tempat_tidurs`): total bed dan yang berstatus terisi.
 * Transport memakai antarmuka TransportKemkes (terikat ke
 * TransportKemkesHttp); tanpa kredensial (`services.kemkes.sirs.url`
 * kosong) kirim berhenti pada status menunggu.
 */
final class LayananSirs
{
    private const JENIS_VALID = ['RL1', 'RL2', 'RL3', 'RL4', 'RL5'];

    public function __construct(private readonly ?TransportKemkes $transport = null) {}

    /**
     * Susun laporan per jenis + periode; idempoten via updateOrCreate.
     */
    public function susun(string $jenis, string $periode, ?int $oleh): LaporanSirs
    {
        if (! in_array($jenis, self::JENIS_VALID, true)) {
            throw new RawatInapException('Jenis laporan SIRS tidak valid. Pilih RL1, RL2, RL3, RL4, atau RL5.');
        }

        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $periode) !== 1) {
            throw new RawatInapException('Periode laporan SIRS tidak valid. Gunakan format YYYY-MM.');
        }

        $totalBed = TempatTidur::query()->count();
        $terisi = TempatTidur::query()->where('status', 'terisi')->count();

        $payload = [
            'jenis' => $jenis,
            'periode' => $periode,
            'total_bed' => $totalBed,
            'terisi' => $terisi,
            'disusun_pada' => now()->toDateTimeString(),
        ];

        return LaporanSirs::query()->updateOrCreate(
            ['jenis' => $jenis, 'periode' => $periode],
            ['payload' => $payload, 'dibuat_oleh' => $oleh],
        )->fresh();
    }

    /**
     * Hitung indikator hunian harian; upsert per tanggal.
     *
     * ALOS/TOI/BTO = 0 karena data keluar/mati per periode belum tersedia
     * di domain ranap (kolom masuk/keluar/mati tercatat 0 sebagai sumbernya).
     */
    public function hitungIndikator(string $tanggal): SirsIndikator
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal) !== 1 || strtotime($tanggal) === false) {
            throw new RawatInapException('Tanggal indikator SIRS tidak valid. Gunakan format YYYY-MM-DD.');
        }

        $totalBed = TempatTidur::query()->count();
        $terisi = TempatTidur::query()->where('status', 'terisi')->count();

        $bor = $totalBed > 0 ? round($terisi / $totalBed * 100, 2) : 0;

        return SirsIndikator::query()->updateOrCreate(
            ['tanggal' => $tanggal],
            [
                'total_bed' => $totalBed,
                'terisi' => $terisi,
                'masuk' => 0,
                'keluar' => 0,
                'mati' => 0,
                'bor' => $bor,
                'alos' => 0,
                'toi' => 0,
                'bto' => 0,
            ],
        )->fresh();
    }

    /**
     * Antrekan kirim laporan; idempoten bila sudah terkirim.
     */
    public function kirim(LaporanSirs $laporan): LaporanSirs
    {
        $laporan = $laporan->fresh() ?? $laporan;

        if ($laporan->status === 'terkirim') {
            return $laporan;
        }

        $laporan->update(['status' => 'menunggu']);

        $konfig = config('services.kemkes.sirs');

        if ($this->transport === null || ! is_array($konfig) || empty($konfig['url'] ?? '')) {
            $laporan->update(['status' => 'menunggu', 'response' => 'transport belum dikonfigurasi']);

            return $laporan->fresh();
        }

        try {
            $hasil = $this->transport->kirimLaporan('sirs', (string) $laporan->jenis, (array) ($laporan->payload ?? []));
        } catch (Throwable $gagal) {
            if (str_contains($gagal->getMessage(), 'belum lengkap')) {
                $laporan->update(['status' => 'menunggu', 'response' => 'transport belum dikonfigurasi']);

                return $laporan->fresh();
            }

            $laporan->update(['status' => 'gagal', 'response' => substr($gagal->getMessage(), 0, 65535)]);

            return $laporan->fresh();
        }

        $kode = (int) ($hasil['kod_http'] ?? 0);
        $isi = $hasil['isi'] ?? [];
        $respons = is_string($isi) ? $isi : (string) json_encode($isi, JSON_UNESCAPED_UNICODE);

        $laporan->update([
            'status' => in_array($kode, [200, 201], true) ? 'terkirim' : 'gagal',
            'response' => $respons !== '' ? $respons : null,
        ]);

        return $laporan->fresh();
    }
}
