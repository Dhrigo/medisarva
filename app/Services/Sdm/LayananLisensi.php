<?php

namespace App\Services\Sdm;

use App\Exceptions\SdmException;
use App\Models\Module\SDM\Dokter;
use App\Models\Sdm\Lisensi;
use Illuminate\Support\Collection;

/**
 * Lisensi tenaga medis (temuan #14 RENCANA-IMPLEMENTASI).
 *
 * SIMGOS menyimpan STR/SIP/SP pada `general/doktersmf` namun tidak pernah
 * menegakkan masa berlakunya. Apps Klinik memeriksa STR aktif sebelum
 * kunjungan dilayani dan memberikan peringatan seluruh lisensi yang
 * akan berakhir.
 */
final class LayananLisensi
{
    /**
     * Dokter yang memiliki STR aktif sehingga sah melayani pasien.
     */
    public function bolehMelayani(Dokter $dokter): bool
    {
        $str = Lisensi::query()
            ->where('dokter_id', $dokter->id)
            ->where('jenis', 'str')
            ->get();

        return $str->contains(fn (Lisensi $lisensi): bool => $lisensi->aktif());
    }

    public function tegakkan(Dokter $dokter): void
    {
        if (! $this->bolehMelayani($dokter)) {
            throw SdmException::strTidakAktif((string) $dokter->id);
        }
    }

    /**
     * Seluruh lisensi yang berakhir dalam span hari tertentu (peringatan).
     *
     * @return Collection<int, Lisensi>
     */
    public function berakhirDalam(\DateTimeInterface $awal, \DateTimeInterface $akhir): Collection
    {
        return Lisensi::query()
            ->whereNotNull('berakhir')
            ->whereBetween('berakhir', [$awal, $akhir])
            ->with('dokter')
            ->orderBy('berakhir')
            ->get();
    }
}
