<?php

namespace App\Http\Controllers\Pembayaran;

use App\Http\Controllers\Controller;
use App\Models\Berkas\BerkasKlaim;
use App\Services\Pembayaran\LayananBerkasKlaim;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Berkas klaim JKN bulanan (N-80.7): himpunan, kirim, dan penerimaan.
 */
class Berkas_Klaim_Controller extends Controller
{
    public function __construct(
        private readonly LayananBerkasKlaim $layanan,
    ) {}

    public function index()
    {
        Gate::authorize('berkas_klaim.view');

        return Inertia::render('module/pembayaran/berkas-klaim/index', [
            'berkas' => BerkasKlaim::query()->latest('id')->paginate(25)->withQueryString(),
        ]);
    }

    public function himpun(Request $request)
    {
        Gate::authorize('berkas_klaim.view');

        $data = $request->validate([
            'tahun' => ['required', 'integer', 'min:2020', 'max:2100'],
            'bulan' => ['required', 'integer', 'min:1', 'max:12'],
            'jenis_pelayanan' => ['required', 'integer', 'in:1,2'],
        ]);

        $berkas = $this->layanan->himpun((int) $data['tahun'], (int) $data['bulan'], (int) $data['jenis_pelayanan']);

        return redirect()->back()->with('success', sprintf(
            'Berkas %d-%d (jenis %d): %d klaim siap, %d belum final.',
            $berkas->tahun,
            $berkas->bulan,
            $berkas->jenis_pelayanan,
            $berkas->kelengkapan['klaim_siap'],
            $berkas->kelengkapan['klaim_belum_final'],
        ));
    }

    public function tandaiDikirim(Request $request, BerkasKlaim $berkas)
    {
        Gate::authorize('berkas_klaim.submit');

        $this->layanan->tandaiDikirim($berkas, (int) $request->user()->id);

        return redirect()->back()->with('success', "Berkas {$berkas->tahun}-{$berkas->bulan} ditandai dikirim.");
    }

    public function tandaiDiterima(Request $request, BerkasKlaim $berkas)
    {
        Gate::authorize('berkas_klaim.submit');

        $this->layanan->tandaiDiterima($berkas);

        return redirect()->back()->with('success', "Berkas {$berkas->tahun}-{$berkas->bulan} diterima.");
    }
}
