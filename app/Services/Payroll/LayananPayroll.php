<?php

namespace App\Services\Payroll;

use App\Models\Module\Payroll\Absensi;
use App\Models\Module\Payroll\Cuti;
use App\Models\Module\Payroll\PegajianGaji;
use App\Models\Module\Payroll\Periode;
use App\Models\User;
use Illuminate\Support\Carbon;
use RuntimeException;

/**
 * Layanan payroll & SDM: penyajian gaji, penutupan periode, dan absensi.
 *
 * Penyajian gaji bersifat idempoten dengan nomor PGJ-{periode}-{pegawai},
 * sehingga penyajian ganda untuk periode yang sama tidak membuat baris baru.
 * Absensi menolak jam keluar yang tidak lebih maju daripada jam masuk.
 */
final class LayananPayroll
{
    /**
     * Catat gaji satu pegawai untuk satu periode.
     *
     * Gaji akhir (jumlah + tunjangan - potongan) tidak pernah di bawah nol;
     * bila potongan melampaui penerimaan, hasilnya dipatok di 0. PPh 21
     * dihitung dari bruto (jumlah + tunjangan): TER untuk bulan berjalan,
     * progresif disetahunkan untuk masa pajak terakhir/Desember; gaji
     * bersih = gaji akhir - PPh 21.
     */
    public function hitungPegajian(
        Periode $periode,
        User $user,
        float $jumlah,
        float $tunjangan = 0.0,
        float $potongan = 0.0,
        ?int $jabatanId = null,
        string $statusPtkp = 'TK/0',
        bool $npwp = true,
        float $iuranPensiun = 0.0,
        string $metodePph = 'ter',
    ): PegajianGaji {
        $bruto = $jumlah + $tunjangan;
        $kalkulator = new KalkulatorPph21;

        if (! in_array($metodePph, ['ter', 'progresif'], true)) {
            throw new RuntimeException("Metode PPh {$metodePph} tidak dikenal.");
        }

        $pph = $metodePph === 'progresif'
            ? $kalkulator->hitungBulanan($bruto, $statusPtkp, $iuranPensiun, $npwp)['pph21_sebulan']
            : $kalkulator->hitungTerBulanan($bruto, $statusPtkp, $npwp)['pph21'];

        return PegajianGaji::updateOrCreate(
            ['nomor' => $this->nomor($periode, $user)],
            [
                'user_id' => $user->id,
                'periode_id' => $periode->id,
                'jabatan_id' => $jabatanId,
                'jumlah' => $jumlah,
                'tunjangan' => $tunjangan,
                'potongan' => $potongan,
                'status_ptkp' => $statusPtkp,
                'npwp' => $npwp,
                'iuran_pensiun' => $iuranPensiun,
                'bruto' => $bruto,
                'pph21' => $pph,
                'metode_pph' => $metodePph,
            ]
        );
    }

    /**
     * Tutup periode payroll: data gajinya dikunci dari perubahan.
     */
    public function tutup(Periode $periode): void
    {
        $periode->update(['harga_lock' => true]);
    }

    /**
     * Verifikasi pengajuan cuti; hanya yang masih menunggu yang bisa
     * disetujui atau ditolak.
     */
    public function verifikasiCuti(Cuti $cuti, string $status): Cuti
    {
        if (! in_array($status, ['disetujui', 'ditolak'], true)) {
            throw new RuntimeException("Status cuti {$status} tidak dikenal.");
        }

        if ($cuti->status !== 'menunggu') {
            throw new RuntimeException('Cuti sudah diverifikasi.');
        }

        $cuti->forceFill(['status' => $status])->save();

        return $cuti->refresh();
    }

    /**
     * Rekonsiliasi PPh 21 masa pajak terakhir: PPh setahun (progresif atas
     * total bruto + iuran setahun) dikurangi total yang sudah dipotong.
     * Positif berarti kurang bayar (dipotong di Desember), negatif berarti
     * lebih bayar. Status PTKP + NPWP diambil dari baris terakhir tahun itu.
     *
     * @return array{bulan: int, bruto_setahun: float, sudah_dipotong: float, pph21_setahun: float, selisih: float}
     */
    public function rekonsiliasi(User $user, int $tahun): array
    {
        $baris = PegajianGaji::query()
            ->where('user_id', $user->id)
            ->whereHas('periode', fn ($query) => $query->whereYear('periode', $tahun))
            ->orderBy('id')
            ->get();

        if ($baris->isEmpty()) {
            throw new RuntimeException("Belum ada pegajian {$tahun} untuk pegawai ini.");
        }

        $terakhir = $baris->last();
        $tahunan = (new KalkulatorPph21)->hitungSetahun(
            (float) $baris->sum('bruto'),
            (string) $terakhir->status_ptkp,
            (float) $baris->sum('iuran_pensiun'),
            (bool) $terakhir->npwp,
        );

        $sudah = round((float) $baris->sum('pph21'), 2);

        return [
            'bulan' => $baris->count(),
            'bruto_setahun' => round((float) $baris->sum('bruto'), 2),
            'sudah_dipotong' => $sudah,
            'pph21_setahun' => $tahunan['pph21_setahun'],
            'selisih' => round($tahunan['pph21_setahun'] - $sudah, 2),
        ];
    }

    /**
     * Pencatat absensi: `masuk` untuk jam masuk, `keluar` untuk jam keluar.
     *
     * @param  'masuk'|'keluar'  $jenis
     */
    public function absen(User $user, string $jenis, ?string $waktu = null): Absensi
    {
        return $jenis === 'keluar'
            ? $this->keluarAbsensi($user, $waktu)
            : $this->masukAbsensi($user, $waktu);
    }

    /**
     * Absen masuk: menulis jam masuk dan tanggal hari ini, status otomatis
     * `hadir`.
     */
    public function masukAbsensi(User $user, ?string $waktu = null): Absensi
    {
        return Absensi::updateOrCreate(
            [
                'user_id' => $user->id,
                'tanggal' => Carbon::today()->toDateString(),
            ],
            [
                'jam_masuk' => $this->jam($waktu),
                'status' => 'hadir',
            ]
        );
    }

    /**
     * Absen keluar: memperbarui jam keluar baris absensi hari itu.
     *
     * @throws RuntimeException bila belum absen masuk atau bila jam keluar
     *                          tidak lebih maju daripada jam masuk.
     */
    public function keluarAbsensi(User $user, ?string $waktu = null): Absensi
    {
        $absensi = Absensi::query()
            ->where('user_id', $user->id)
            ->where('tanggal', Carbon::today()->toDateString())
            ->first();

        if ($absensi === null) {
            throw new RuntimeException('belum absen masuk');
        }

        $jamKeluar = $this->jam($waktu);

        if ((string) $absensi->jam_masuk >= $jamKeluar) {
            throw new RuntimeException('absensi ditutup');
        }

        $absensi->update(['jam_keluar' => $jamKeluar]);

        return $absensi;
    }

    /**
     * Nomor idempoten penyajian gaji: PGJ-{periode}-{pegawai}.
     */
    private function nomor(Periode $periode, User $user): string
    {
        return "PGJ-{$periode->id}-{$user->id}";
    }

    /**
     * Rapikan teks jam menjadi `H:i:s` agar perbandingan antar waktu konsisten.
     */
    private function jam(?string $waktu): string
    {
        $waktu ??= now()->format('H:i:s');

        if (preg_match('/^\d{1,2}:\d{2}$/', $waktu) === 1) {
            $waktu .= ':00';
        }

        return $waktu;
    }
}
