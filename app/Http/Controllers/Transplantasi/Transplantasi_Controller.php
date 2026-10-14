<?php

namespace App\Http\Controllers\Transplantasi;

use App\Http\Controllers\Controller;
use App\Models\Transplantasi\AntrianTransplantasi;
use App\Services\Transplantasi\LayananTransplantasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Antrean penerima organ dan pencocokan donor.
 */
class Transplantasi_Controller extends Controller
{
    public function __construct(
        private readonly LayananTransplantasi $layanan,
    ) {}

    public function index()
    {
        Gate::authorize('transplantasi.view');

        return Inertia::render('module/transplantasi/index', [
            'antreans' => AntrianTransplantasi::query()->latest('id')->paginate(25),
        ]);
    }

    public function store(Request $request)
    {
        Gate::authorize('transplantasi.create');

        $data = $request->validate([
            'pasien_id' => ['required', 'integer'],
            'organ' => ['required', 'in:ginjal,hati,jantung,paru'],
            'gol_darah' => ['nullable', 'string', 'max:5'],
            'tanggal_daftar' => ['required', 'date'],
            'prioritas' => ['nullable', 'integer'],
        ]);

        $this->layanan->daftar($data);

        return back()->with('success', 'Antrean transplantasi berhasil ditambahkan.');
    }

    public function cocokkan(Request $request)
    {
        Gate::authorize('transplantasi.create');

        $data = $request->validate([
            'organ' => ['required', 'in:ginjal,hati,jantung,paru'],
            'gol_darah' => ['nullable', 'string', 'max:5'],
        ]);

        $cocok = $this->layanan->cocokkan($data['organ'], $data['gol_darah'] ?? null);

        if ($cocok === null) {
            return back()->with('error', 'Tidak ada antrean yang cocok.');
        }

        return back()->with('success', 'Antrean cocok ditemukan.');
    }
}
