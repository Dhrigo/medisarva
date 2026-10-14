<?php

namespace App\Http\Controllers\Prog;

use App\Http\Controllers\Controller;
use App\Models\Prog\SpmCapaian;
use App\Services\Prog\LayananSpm;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use RuntimeException;

/**
 * Capaian SPM per indikator + periode bulanan.
 */
class Spm_Controller extends Controller
{
    public function __construct(
        private readonly LayananSpm $layanan,
    ) {}

    /**
     * Daftar capaian + ringkasan persen periode berjalan.
     */
    public function index(Request $request)
    {
        Gate::authorize('spm.view');

        $periode = (string) ($request->query('periode', now()->format('Y-m')));

        return Inertia::render('module/prog/spm/index', [
            'daftar' => SpmCapaian::query()
                ->when($request->query('periode'), fn ($query, $p) => $query->where('periode', $p))
                ->orderBy('indikator')
                ->paginate(25)
                ->withQueryString(),
            'ringkasan' => $this->layanan->ringkasan($periode),
            'periode' => $periode,
        ]);
    }

    /**
     * Susun capaian SPM; idempoten per (indikator, periode).
     */
    public function susun(Request $request)
    {
        Gate::authorize('spm.susun');

        $data = $request->validate([
            'indikator' => ['required', 'string', 'max:100'],
            'target' => ['required', 'numeric', 'min:0'],
            'capaian' => ['required', 'numeric', 'min:0'],
            'periode' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
        ]);

        try {
            $this->layanan->susun($data);
        } catch (RuntimeException $galat) {
            return back()->with('error', $galat->getMessage());
        }

        return back()->with('success', 'Capaian SPM berhasil disusun.');
    }
}
