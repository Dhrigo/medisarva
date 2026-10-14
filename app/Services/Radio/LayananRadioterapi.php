<?php

namespace App\Services\Radio;

use App\Models\Radio\RadioterapiJadwal;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Penjadwalan fraksi radioterapi.
 *
 * Nomor fraksi wajib berurutan per pasien: fraksi pertama harus 1 dan fraksi
 * berikutnya harus tepat satu di atas fraksi tertinggi yang sudah tercatat.
 * Penyelesaian dan pembatalan hanya berlaku dari status terjadwal.
 */
final class LayananRadioterapi
{
    /**
     * Menjadwalkan satu fraksi penyinaran.
     *
     * @param  array<string, mixed>  $data
     */
    public function jadwalkan(array $data): RadioterapiJadwal
    {
        return DB::transaction(function () use ($data): RadioterapiJadwal {
            $pasienId = (int) ($data['pasien_id'] ?? 0);
            $diminta = (int) ($data['fraksi_ke'] ?? 0);

            $maks = (int) RadioterapiJadwal::query()
                ->where('pasien_id', $pasienId)
                ->max('fraksi_ke');

            $harusnya = $maks + 1;

            if ($diminta !== $harusnya) {
                throw new RuntimeException("Fraksi harus berurutan: fraksi berikutnya untuk pasien ini adalah {$harusnya}.");
            }

            return RadioterapiJadwal::create([
                'pasien_id' => $pasienId,
                'tanggal' => $data['tanggal'],
                'fraksi_ke' => $diminta,
                'dosis_gray' => (float) ($data['dosis_gray'] ?? 0),
                'jenis' => $data['jenis'] ?? 'eksternal',
                'status' => 'terjadwal',
                'catatan' => $data['catatan'] ?? null,
            ]);
        });
    }

    /**
     * Menandai fraksi selesai diberikan.
     */
    public function selesaikan(RadioterapiJadwal $jadwal): RadioterapiJadwal
    {
        if ($jadwal->status !== 'terjadwal') {
            throw new RuntimeException('Hanya jadwal terjadwal yang dapat diselesaikan.');
        }

        $jadwal->update(['status' => 'selesai']);

        return $jadwal->refresh();
    }

    /**
     * Membatalkan fraksi yang masih terjadwal.
     */
    public function batalkan(RadioterapiJadwal $jadwal): RadioterapiJadwal
    {
        if ($jadwal->status !== 'terjadwal') {
            throw new RuntimeException('Hanya jadwal terjadwal yang dapat dibatalkan.');
        }

        $jadwal->update(['status' => 'batal']);

        return $jadwal->refresh();
    }
}
