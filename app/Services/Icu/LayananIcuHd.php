<?php

namespace App\Services\Icu;

use App\Models\Hd\HdJadwal;
use App\Models\Icu\IcuPenilaian;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Penilaian ICU dan penjadwalan hemodialisa.
 *
 * Aturan yang ditegakkan:
 * - kategori penilaian selalu dihitung server dari skor
 *   (<=30 ringan, <=70 sedang, selebihnya berat);
 * - ventilator hanya sah bila skor >= 40 (inkonsisten klinis bila di bawah);
 * - satu pasien tidak dijadwalkan dua kali pada tanggal dan sesi yang sama;
 * - penyelesaian dan pembatalan HD hanya berlaku dari status terjadwal.
 */
final class LayananIcuHd
{
    /**
     * Simpan penilaian ICU dengan kategori otomatis dari skor.
     *
     * @param  array<string, mixed>  $data
     */
    public function nilaiIcu(array $data): IcuPenilaian
    {
        return DB::transaction(function () use ($data): IcuPenilaian {
            $skor = (int) ($data['skor'] ?? 0);
            $ventilator = (bool) ($data['ventilator'] ?? false);

            if ($ventilator && $skor < 40) {
                throw new RuntimeException('Inkonsisten klinis: ventilator membutuhkan skor minimal 40.');
            }

            return IcuPenilaian::create([
                'layanan_id' => $data['layanan_id'] ?? null,
                'pasien_id' => $data['pasien_id'],
                'tanggal' => $data['tanggal'],
                'ventilator' => $ventilator,
                'skor' => $skor,
                'kategori' => $this->kategoriDariSkor($skor),
                'catatan' => $data['catatan'] ?? null,
            ]);
        });
    }

    /**
     * Jadwalkan sesi hemodialisa; tolak double-booking pasien+tanggal+sesi.
     *
     * @param  array<string, mixed>  $data
     */
    public function jadwalkanHd(array $data): HdJadwal
    {
        return DB::transaction(function () use ($data): HdJadwal {
            $ganda = HdJadwal::query()
                ->where('pasien_id', $data['pasien_id'])
                ->whereDate('tanggal', $data['tanggal'])
                ->where('sesi', $data['sesi'])
                ->exists();

            if ($ganda) {
                throw new RuntimeException('Jadwal HD ganda: pasien sudah terjadwal pada tanggal dan sesi tersebut.');
            }

            return HdJadwal::create([
                'pasien_id' => $data['pasien_id'],
                'layanan_id' => $data['layanan_id'] ?? null,
                'tanggal' => $data['tanggal'],
                'sesi' => $data['sesi'],
                'status' => 'terjadwal',
                'catatan' => $data['catatan'] ?? null,
            ]);
        });
    }

    /**
     * Tandai jadwal HD selesai; hanya dari status terjadwal.
     */
    public function selesaikanHd(HdJadwal $jadwal): HdJadwal
    {
        return DB::transaction(function () use ($jadwal): HdJadwal {
            if ($jadwal->status !== 'terjadwal') {
                throw new RuntimeException('Hanya jadwal terjadwal yang dapat diselesaikan.');
            }

            $jadwal->update(['status' => 'selesai']);

            return $jadwal->refresh();
        });
    }

    /**
     * Batalkan jadwal HD; hanya dari status terjadwal.
     */
    public function batalkanHd(HdJadwal $jadwal): HdJadwal
    {
        return DB::transaction(function () use ($jadwal): HdJadwal {
            if ($jadwal->status !== 'terjadwal') {
                throw new RuntimeException('Hanya jadwal terjadwal yang dapat dibatalkan.');
            }

            $jadwal->update(['status' => 'batal']);

            return $jadwal->refresh();
        });
    }

    /**
     * Kategori klinis dari skor 0-100.
     */
    private function kategoriDariSkor(int $skor): string
    {
        if ($skor <= 30) {
            return 'ringan';
        }

        if ($skor <= 70) {
            return 'sedang';
        }

        return 'berat';
    }
}
