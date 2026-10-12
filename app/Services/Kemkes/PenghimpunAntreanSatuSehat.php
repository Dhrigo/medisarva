<?php

namespace App\Services\Kemkes;

use App\Models\Kemkes\KemkesSinkron;
use App\Models\Lab\LabHasil;
use App\Models\Module\Pasien\Pasien;
use App\Models\Module\Pemdaftaran\Pendaftaran;

/**
 * Penghimpun antrean Satu Sehat dari model lokal.
 *
 * Pembungkus tipis: bentuk kunci idempoten (pasien:{id}, kunjungan:{id},
 * labhasil:{id}) lalu menitipkan ke mesin antrean lewat SintesisFhir.
 */
final class PenghimpunAntreanSatuSehat
{
    public function __construct(
        private readonly LayananSinkronSatuSehat $mesin,
        private readonly SintesisFhir $sintesis,
    ) {}

    public function antriPasien(Pasien $pasien): KemkesSinkron
    {
        return $this->mesin->antri('patient', 'pasien:'.$pasien->id, $this->sintesis->pasien($pasien));
    }

    public function antriKunjungan(Pendaftaran $pendaftaran): KemkesSinkron
    {
        $ref = $this->mesin->refTerkirim('patient', 'pasien:'.$pendaftaran->pasien_id);

        return $this->mesin->antri(
            'encounter',
            'kunjungan:'.$pendaftaran->id,
            $this->sintesis->kunjungan($pendaftaran, $ref),
        );
    }

    public function antriHasilLab(LabHasil $hasil): KemkesSinkron
    {
        $refPasien = $this->mesin->refTerkirim('patient', 'pasien:'.($hasil->order->pasien_id ?? ''));
        $refKunjungan = $this->mesin->refTerkirim('encounter', 'kunjungan:'.($hasil->order->pendaftaran_id ?? ''));

        return $this->mesin->antri(
            'observation',
            'labhasil:'.$hasil->id,
            $this->sintesis->observasiLab($hasil, $refPasien, $refKunjungan),
        );
    }
}
