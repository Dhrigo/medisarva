<?php

namespace App\Services;

use App\Models\Module\Pelayanan\Pelayanan_status;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class PelayananStatusService
{
    /**
     * Helper to trigger monitor update via cache
     */
    private function triggerMonitorUpdate()
    {
        $id = uniqid();
        Log::info('PelayananStatusService: Triggering Monitor Update. ID: '.$id);

        // Set unique ID terakhir update data antrian
        // Monitor_Controller akan check key ini untuk push data baru via SSE
        cache()->put('monitor_last_update', $id, now()->addMinutes(30));
    }

    /**
     * Ambil status pelayanan berdasarkan nomor register
     */
    public function ambilStatus($nomorRegister)
    {
        return Pelayanan_status::firstOrCreate(
            ['nomor_register' => $nomorRegister],
            [
                'status_daftar' => 0,
                'status_perawat' => 0,
                'status_bidan' => 0,
                'status_dokter' => 0,
            ]
        );
    }

    /**
     * Tandai status daftar hadir (2)
     */
    public function tandaiDaftarHadir($nomorRegister)
    {
        $status = Pelayanan_status::updateOrCreate(
            ['nomor_register' => $nomorRegister],
            [
                'status_daftar' => 2,
            ]
        );
        $this->triggerMonitorUpdate();

        return $status;
    }

    /**
     * Tandai status bidan sedang berjalan (1)
     */
    public function tandaiBidanBerjalan($nomorRegister)
    {
        $status = Pelayanan_status::updateOrCreate(
            ['nomor_register' => $nomorRegister],
            [
                'status_bidan' => 1,
                'waktu_panggil_bidan' => Carbon::now(),
                'status_perawat' => 3,
            ]
        );
        $this->triggerMonitorUpdate();

        return $status;
    }

    /**
     * Tandai status bidan selesai (2)
     */
    public function tandaiBidanSelesai($nomorRegister)
    {
        $status = Pelayanan_status::updateOrCreate(
            ['nomor_register' => $nomorRegister],
            [
                'status_bidan' => 2,
            ]
        );
        $this->triggerMonitorUpdate();

        return $status;
    }

    /**
     * Set status bidan secara manual
     */
    public function setStatusBidan($nomorRegister, $status)
    {
        $res = Pelayanan_status::updateOrCreate(
            ['nomor_register' => $nomorRegister],
            [
                'status_bidan' => $status,
            ]
        );
        $this->triggerMonitorUpdate();

        return $res;
    }

    /**
     * Tandai status bidan selesai penuh (4)
     */
    public function tandaiBidanSelesaiPenuh($nomorRegister)
    {
        $status = Pelayanan_status::updateOrCreate(
            ['nomor_register' => $nomorRegister],
            [
                'status_bidan' => 4,
            ]
        );
        $this->triggerMonitorUpdate();

        return $status;
    }

    /**
     * Set waktu panggil bidan
     */
    public function setWaktuPanggilBidan($nomorRegister)
    {
        $status = Pelayanan_status::updateOrCreate(
            ['nomor_register' => $nomorRegister],
            [
                'waktu_panggil_bidan' => Carbon::now(),
            ]
        );
        $this->triggerMonitorUpdate();

        return $status;
    }

    /**
     * Tandai status perawat sedang berjalan (1)
     */
    public function tandaiPerawatBerjalan($nomorRegister)
    {
        $status = Pelayanan_status::updateOrCreate(
            ['nomor_register' => $nomorRegister],
            [
                'status_perawat' => 1,
                'waktu_panggil_perawat' => Carbon::now(),
            ]
        );
        $this->triggerMonitorUpdate();

        return $status;
    }

    /**
     * Tandai status perawat selesai (2)
     */
    public function tandaiPerawatSelesai($nomorRegister)
    {
        $status = Pelayanan_status::updateOrCreate(
            ['nomor_register' => $nomorRegister],
            [
                'status_perawat' => 2,
            ]
        );
        $this->triggerMonitorUpdate();

        return $status;
    }

    /**
     * Tandai status perawat final (3)
     */
    public function tandaiPerawatFinal($nomorRegister)
    {
        $status = Pelayanan_status::updateOrCreate(
            ['nomor_register' => $nomorRegister],
            [
                'status_perawat' => 3,
            ]
        );
        $this->triggerMonitorUpdate();

        return $status;
    }

    /**
     * Tandai status dokter sedang berjalan (1)
     */
    public function tandaiDokterBerjalan($nomorRegister)
    {
        $status = Pelayanan_status::updateOrCreate(
            ['nomor_register' => $nomorRegister],
            [
                'status_dokter' => 1,
                'waktu_panggil_dokter' => Carbon::now(),
                'status_perawat' => 3,
            ]
        );
        $this->triggerMonitorUpdate();

        return $status;
    }

    /**
     * Tandai status dokter selesai (2)
     */
    public function tandaiDokterSelesai($nomorRegister)
    {
        $status = Pelayanan_status::updateOrCreate(
            ['nomor_register' => $nomorRegister],
            [
                'status_dokter' => 2,
            ]
        );
        $this->triggerMonitorUpdate();

        return $status;
    }

    /**
     * Tandai status dokter selesai penuh (4)
     */
    public function tandaiDokterSelesaiPenuh($nomorRegister)
    {
        $status = Pelayanan_status::updateOrCreate(
            ['nomor_register' => $nomorRegister],
            [
                'status_dokter' => 4,
            ]
        );
        $this->triggerMonitorUpdate();

        return $status;
    }

    /**
     * Set status dokter secara manual
     */
    public function setStatusDokter($nomorRegister, $status)
    {
        $res = Pelayanan_status::updateOrCreate(
            ['nomor_register' => $nomorRegister],
            [
                'status_dokter' => $status,
            ]
        );
        $this->triggerMonitorUpdate();

        return $res;
    }

    /**
     * Set waktu panggil dokter
     */
    public function setWaktuPanggilDokter($nomorRegister)
    {
        $status = Pelayanan_status::updateOrCreate(
            ['nomor_register' => $nomorRegister],
            [
                'waktu_panggil_dokter' => Carbon::now(),
            ]
        );
        $this->triggerMonitorUpdate();

        return $status;
    }

    /**
     * Tandai Bidan Hadir (Atomic Update)
     * Set status_bidan=1, waktu_panggil_bidan=now, status_perawat=3
     */
    public function setBidanHadir($nomorRegister)
    {
        // Ensure record exists
        $status = Pelayanan_status::firstOrCreate(['nomor_register' => $nomorRegister]);

        // Force update via query builder to bypass dirty checking
        Pelayanan_status::where('nomor_register', $nomorRegister)->update([
            'status_bidan' => 1,
            'waktu_panggil_bidan' => Carbon::now(),
            'status_perawat' => 3,
        ]);

        $this->triggerMonitorUpdate();

        return $status;
    }

    /**
     * Tandai Dokter Hadir (Atomic Update)
     * Set status_dokter=1, waktu_panggil_dokter=now, status_perawat=3
     */
    public function setDokterHadir($nomorRegister)
    {
        // Ensure record exists
        $status = Pelayanan_status::firstOrCreate(['nomor_register' => $nomorRegister]);

        // Force update via query builder to bypass dirty checking
        Pelayanan_status::where('nomor_register', $nomorRegister)->update([
            'status_dokter' => 1,
            'waktu_panggil_dokter' => Carbon::now(),
            'status_perawat' => 3,
        ]);

        $this->triggerMonitorUpdate();

        return $status;
    }
}
