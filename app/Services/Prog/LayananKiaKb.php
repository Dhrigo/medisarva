<?php

namespace App\Services\Prog;

use App\Models\Prog\KbPeserta;
use App\Models\Prog\KiaKunjungan;
use App\Models\Prog\KiaRegister;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Pendaftaran ibu KIA, pencatatan kunjungan ANC/PNC/bayi/balita,
 * serta pendaftaran dan kontrol ulang peserta KB.
 *
 * Aturan yang ditegakkan:
 * - kunjungan ditolak bila register sudah berstatus selesai;
 * - tanggal kontrol KB harus setelah tanggal pasang.
 */
final class LayananKiaKb
{
    /**
     * Mendaftarkan ibu ke register KIA.
     *
     * @param  array<string, mixed>  $data
     */
    public function daftarIbu(array $data): KiaRegister
    {
        return DB::transaction(function () use ($data): KiaRegister {
            return KiaRegister::create($data);
        });
    }

    /**
     * Mencatat kunjungan pada register ibu.
     *
     * @param  array<string, mixed>  $data
     */
    public function catatKunjungan(KiaRegister $register, array $data): KiaKunjungan
    {
        return DB::transaction(function () use ($register, $data): KiaKunjungan {
            if ($register->status === 'selesai') {
                throw new RuntimeException('Kunjungan ditolak: register KIA sudah selesai.');
            }

            return $register->kunjungans()->create($data);
        });
    }

    /**
     * Mendaftarkan peserta KB baru.
     *
     * @param  array<string, mixed>  $data
     */
    public function daftarKb(array $data): KbPeserta
    {
        return DB::transaction(function () use ($data): KbPeserta {
            return KbPeserta::create($data);
        });
    }

    /**
     * Menjadwalkan kontrol ulang peserta KB.
     */
    public function kontrolUlang(KbPeserta $peserta, string $tanggal): KbPeserta
    {
        return DB::transaction(function () use ($peserta, $tanggal): KbPeserta {
            $kontrol = Carbon::parse($tanggal)->startOfDay();
            $pasang = Carbon::parse($peserta->tanggal_pasang)->startOfDay();

            if ($kontrol->lte($pasang)) {
                throw new RuntimeException('Tanggal kontrol harus setelah tanggal pasang.');
            }

            $peserta->update(['kontrol_berikutnya' => $kontrol->toDateString()]);

            return $peserta;
        });
    }
}
