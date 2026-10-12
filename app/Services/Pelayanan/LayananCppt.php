<?php

namespace App\Services\Pelayanan;

use App\Exceptions\CpptException;
use App\Models\Pelayanan\Cppt;
use Illuminate\Support\Facades\DB;

/**
 * Siklus CPPT: simpan, finalkan, verifikasi DPJP, dan koreksi.
 *
 * SIMGOS menolak DELETE (405) dan mewajibkan verifikasi oleh DPJP, tetapi entri
 * terverifikasi tetap dapat disunting tanpa jejak. Apps Klinik menutup lubang itu:
 * setelah final, konten tidak boleh diubah. Perbaikan dilakukan dengan entri baru
 * yang merujuk entri lama.
 */
final class LayananCppt
{
    /**
     * Simpan entri CPPT baru.
     */
    public function simpan(array $data, ?int $oleh): Cppt
    {
        return DB::transaction(function () use ($data, $oleh): Cppt {
            $cppt = Cppt::create([
                ...$data,
                'oleh' => $oleh,
                'status' => 'draf',
            ]);

            $cppt->pasien_id = $cppt->pendaftaran->pasien_id;
            $cppt->save();

            return $cppt;
        });
    }

    /**
     * Finalkan entri: konten dikunci.
     */
    public function finalkan(Cppt $cppt): Cppt
    {
        if ($cppt->final()) {
            throw CpptException::sudahFinal();
        }

        if (blank($cppt->subjektif) && blank($cppt->objektif) && blank($cppt->asesmen) && blank($cppt->rencana)) {
            throw CpptException::kosong();
        }

        $cppt->update(['status' => 'final']);

        return $cppt;
    }

    /**
     * Ubah entri yang masih draf.
     */
    public function ubah(Cppt $cppt, array $data): Cppt
    {
        if ($cppt->final()) {
            throw CpptException::terkunci();
        }

        $cppt->update($data);

        return $cppt;
    }

    /**
     * Verifikasi oleh DPJP.
     *
     * SIMGOS menolak selain DPJP dengan pesan 'Verifikasi CPPT hanya dapat
     * di lakukan oleh DPJP terkait'. Apps Klinik meniru aturan itu; identitas
     * DPJP dicek lewat kode dokter pada pendaftaran.
     */
    public function verifikasi(Cppt $cppt, int $dokterId): Cppt
    {
        if (! $cppt->final()) {
            throw CpptException::belumFinal();
        }

        if ($cppt->diverifikasi_oleh !== null) {
            throw CpptException::sudahDiverifikasi();
        }

        $kodeDokter = DB::table('dokters')->where('id', $dokterId)->value('kode');
        $dokterPendaftaran = $cppt->pendaftaran->dokter_id;
        $kodePendaftaran = $dokterPendaftaran === null
            ? null
            : DB::table('dokters')->where('id', (int) $dokterPendaftaran)->value('kode');

        if ($kodeDokter === null || $kodeDokter !== $kodePendaftaran) {
            throw CpptException::bukanDpjp();
        }

        $cppt->update([
            'diverifikasi_oleh' => $dokterId,
            'diverifikasi_pada' => now(),
        ]);

        return $cppt;
    }

    /**
     * Koreksi entri final dengan entri baru.
     */
    public function koreksi(Cppt $cppt, array $data, ?int $oleh): Cppt
    {
        if (! $cppt->final()) {
            throw CpptException::belumFinal();
        }

        return DB::transaction(function () use ($cppt, $data, $oleh): Cppt {
            $baru = $this->simpan($data, $oleh);

            $baru->update(['mengoreksi_cppt_id' => $cppt->id]);

            return $baru;
        });
    }
}
