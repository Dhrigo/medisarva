<?php

namespace App\Http\Middleware;

use App\Models\Settings\Setting_Fasilitas;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menolak akses ke route bila modulnya tidak aktif pada instalasi ini.
 *
 * Instalasi klinik pratam dan klinik utama tidak menjalankan rawat inap, bedah,
 * obstetri, maupun INA-CBG. Tanpa gerbang ini, pengguna klinik tetap dapat
 * membuka route rumah sakit hanya dengan mengetik URL.
 *
 * Pemasangan:
 *   Route::middleware(['auth', 'modul:bedah'])->group(...)
 *   Route::middleware(['auth', 'modul:rawat_inap,obstetri'])->group(...)
 */
class EnsureModulAktif
{
    public function handle(Request $request, Closure $next, string ...$modul): Response
    {
        $fasilitas = Setting_Fasilitas::aktif();

        // Belum ada konfigurasi fasilitas: biarkan lewat agar instalasi baru
        // tidak terkunci total sebelum seeding dijalankan.
        if ($fasilitas === null) {
            return $next($request);
        }

        foreach ($modul as $kode) {
            if (! $fasilitas->bolehModul($kode)) {
                abort(403, 'Modul tidak aktif pada jenis fasilitas ini.');
            }
        }

        return $next($request);
    }
}
