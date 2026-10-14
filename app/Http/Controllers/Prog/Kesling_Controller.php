<?php

namespace App\Http\Controllers\Prog;

use App\Http\Controllers\Controller;
use App\Models\Prog\KeslingPemeriksaan;
use App\Services\Prog\LayananGiziKesling;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Pencatatan pemeriksaan kesehatan lingkungan.
 */
class Kesling_Controller extends Controller
{
    public function __construct(
        private readonly LayananGiziKesling $layanan,
    ) {}

    /**
     * Daftar 25 pemeriksaan terbaru.
     */
    public function index()
    {
        Gate::authorize('kesling.view');

        return Inertia::render('module/prog/kesling/index', [
            'daftar' => KeslingPemeriksaan::query()->latest('id')->paginate(25),
        ]);
    }

    /**
     * Catat pemeriksaan kesehatan lingkungan.
     */
    public function store(Request $request)
    {
        Gate::authorize('kesling.create');

        $data = $request->validate([
            'jenis' => ['required', 'in:air,jamban,limbah,vektor'],
            'lokasi' => ['required', 'string', 'max:150'],
            'tanggal' => ['required', 'date'],
            'hasil' => ['required', 'in:baik,cukup,kurang'],
            'tindak_lanjut' => ['nullable', 'string'],
            'petugas' => ['nullable', 'string', 'max:100'],
        ]);

        $this->layanan->catatKesling($data);

        return back()->with('success', 'Pemeriksaan kesling berhasil dicatat.');
    }
}
