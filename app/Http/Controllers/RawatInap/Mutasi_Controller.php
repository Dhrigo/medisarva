<?php

namespace App\Http\Controllers\RawatInap;

use App\Exceptions\RawatInapException;
use App\Http\Controllers\Controller;
use App\Models\RawatInap\MutasiRuang;
use App\Services\RawatInap\LayananMutasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Mutasi ruang rawat inap.
 */
class Mutasi_Controller extends Controller
{
    public function __construct(
        private readonly LayananMutasi $layanan,
    ) {}

    /**
     * Daftar mutasi ruang.
     */
    public function index(Request $request)
    {
        Gate::authorize('rawat_inap.view');

        $daftar = MutasiRuang::query()
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('module/rawat-inap/mutasi/index', [
            'daftar' => $daftar,
        ]);
    }

    /**
     * Catat mutasi ruang baru.
     */
    public function store(Request $request)
    {
        Gate::authorize('rawat_inap.mutasi');

        $data = $request->validate([
            'pendaftaran_id' => ['nullable', 'integer'],
            'pasien_id' => ['nullable', 'integer'],
            'kamar_asal' => ['nullable', 'string', 'max:60'],
            'kamar_tujuan' => ['required', 'string', 'max:60'],
            'kelas_asal' => ['nullable', 'string', 'max:10'],
            'kelas_tujuan' => ['nullable', 'string', 'max:10'],
            'tanggal' => ['required', 'date'],
            'alasan' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $this->layanan->catat($data, $request->user()?->id);
        } catch (RawatInapException $galat) {
            return back()->with('error', $galat->getMessage());
        }

        return back()->with('success', 'Mutasi ruang tersimpan.');
    }
}
