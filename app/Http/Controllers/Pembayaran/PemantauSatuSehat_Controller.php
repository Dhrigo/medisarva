<?php

namespace App\Http\Controllers\Pembayaran;

use App\Http\Controllers\Controller;
use App\Models\Kemkes\KemkesSinkron;
use App\Services\Kemkes\LayananSinkronSatuSehat;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Pemantau antrean Satu Sehat: apa yang menunggu, selesai, dan gagal
 * permanen; tombol kiriman ulang untuk entri menunggu.
 */
class PemantauSatuSehat_Controller extends Controller
{
    public function __construct(
        private readonly LayananSinkronSatuSehat $mesin,
    ) {}

    public function index()
    {
        Gate::authorize('bridging_satusehat.view');

        return Inertia::render('module/monitor/satu-sehat/index', [
            'entri' => KemkesSinkron::query()
                ->latest('id')
                ->paginate(50)
                ->withQueryString(),
            'ringkasan' => [
                'menunggu' => KemkesSinkron::query()->where('status_request', 'menunggu')->count(),
                'selesai' => KemkesSinkron::query()->where('status_request', 'selesai')->count(),
                'gagal_permanen' => KemkesSinkron::query()->where('status_request', 'gagal_permanen')->count(),
            ],
        ]);
    }

    public function kirim(KemkesSinkron $kemkesSinkron)
    {
        Gate::authorize('bridging_satusehat.send');

        $hasil = $this->mesin->kirim($kemkesSinkron->fresh());

        $pesan = match ($hasil->status_request) {
            'selesai' => "Entri {$hasil->resource} {$hasil->kunci_lokal} selesai (ref: {$hasil->ref_id}).",
            'gagal_permanen' => "Entri {$hasil->kunci_lokal} gagal permanen (HTTP {$hasil->kode_http}); perbaiki data.",
            default => "Entri {$hasil->kunci_lokal} masih menunggu (HTTP {$hasil->kode_http}).",
        };

        return redirect()->back()->with($hasil->status_request === 'selesai' ? 'success' : 'error', $pesan);
    }
}
