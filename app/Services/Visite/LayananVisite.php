<?php

namespace App\Services\Visite;

use App\Exceptions\VisiteException;
use App\Models\Visite\Visite;
use Illuminate\Support\Facades\DB;

/**
 * Pencatatan visite dokter.
 *
 * Satu dokter tidak dicatat dua kali pada tanggal dan pendaftaran yang sama;
 * penyelesaian dan pembatalan hanya berlaku dari status terjadwal.
 */
final class LayananVisite
{
    /**
     * Catat visite baru.
     *
     * @param  array<string, mixed>  $data
     */
    public function catat(array $data, ?int $oleh): Visite
    {
        return DB::transaction(function () use ($data, $oleh): Visite {
            $pendaftaranId = $data['pendaftaran_id'] ?? null;
            $dokterId = (int) $data['dokter_id'];
            $tanggal = $data['tanggal'];

            $duplikat = Visite::query()
                ->where('dokter_id', $dokterId)
                ->whereDate('tanggal', $tanggal)
                ->when(
                    $pendaftaranId === null,
                    fn ($query) => $query->whereNull('pendaftaran_id'),
                    fn ($query) => $query->where('pendaftaran_id', $pendaftaranId),
                )
                ->exists();

            if ($duplikat) {
                throw VisiteException::sudahTerjadwal();
            }

            return Visite::create([
                'pendaftaran_id' => $pendaftaranId,
                'pasien_id' => $data['pasien_id'] ?? null,
                'dokter_id' => $dokterId,
                'tanggal' => $tanggal,
                'jam' => $data['jam'] ?? null,
                'catatan' => $data['catatan'] ?? null,
                'status' => 'terjadwal',
                'dibuat_oleh' => $oleh,
            ]);
        });
    }

    /**
     * Tandai visite selesai.
     */
    public function selesaikan(Visite $visite): Visite
    {
        if ($visite->status !== 'terjadwal') {
            throw VisiteException::hanyaTerjadwalDapatDiselesaikan();
        }

        $visite->update(['status' => 'selesai']);

        return $visite->refresh();
    }

    /**
     * Batalkan visite.
     */
    public function batalkan(Visite $visite): Visite
    {
        if ($visite->status !== 'terjadwal') {
            throw VisiteException::hanyaTerjadwalDapatDibatalkan();
        }

        $visite->update(['status' => 'batal']);

        return $visite->refresh();
    }
}
