<?php

namespace App\Http\Controllers\Sirs;

use App\Exceptions\RawatInapException;
use App\Http\Controllers\Controller;
use App\Models\Sirs\LaporanSirs;
use App\Models\Sirs\SirsIndikator;
use App\Services\Sirs\LayananSirs;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\RedirectResponse;

/**
 * Daftar antrean penyusunan + kirim laporan SIRS (RL1-RL5).
 */
class Sirs_Controller extends Controller
{
    public function index(): Response
    {
        Gate::authorize('sirs.view');

        return Inertia::render('module/sirs/index', [
            'daftar' => LaporanSirs::query()->latest('id')->paginate(25)->withQueryString(),
            'indikatorTerakhir' => SirsIndikator::query()->latest('tanggal')->first(),
        ]);
    }

    public function susun(Request $request, LayananSirs $layanan): RedirectResponse
    {
        Gate::authorize('sirs.susun');

        $data = $request->validate([
            'jenis' => ['required', 'in:RL1,RL2,RL3,RL4,RL5'],
            'periode' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
        ]);

        try {
            $layanan->susun((string) $data['jenis'], (string) $data['periode'], $request->user()?->id);
        } catch (RawatInapException $galat) {
            return back()->with('error', $galat->getMessage());
        }

        return back()->with('success', 'Laporan SIRS disusun.');
    }

    public function kirim(Request $request, LaporanSirs $laporan, LayananSirs $layanan): RedirectResponse
    {
        Gate::authorize('sirs.kirim');

        $hasil = $layanan->kirim($laporan);

        return back()->with('success', 'Laporan berstatus '.$hasil->status.'.');
    }
}
