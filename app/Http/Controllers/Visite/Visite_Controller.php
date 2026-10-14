<?php

namespace App\Http\Controllers\Visite;

use App\Exceptions\VisiteException;
use App\Http\Controllers\Controller;
use App\Models\Module\SDM\Dokter;
use App\Models\Visite\Visite;
use App\Services\Visite\LayananVisite;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Daftar dan pencatatan visite dokter.
 */
class Visite_Controller extends Controller
{
    public function __construct(
        private readonly LayananVisite $layanan,
    ) {}

    /**
     * Daftar visite dengan filter tanggal dan nama dokter.
     */
    public function index(Request $request)
    {
        Gate::authorize('visite.view');

        $daftar = Visite::query()
            ->with(['dokter:id,nama', 'pasien:id,nama'])
            ->when($request->query('tanggal'), fn ($query, $tanggal) => $query->whereDate('tanggal', $tanggal))
            ->when($request->query('q'), fn ($query, $q) => $query->whereHas('dokter', fn ($dokter) => $dokter->where('nama', 'like', "%{$q}%")))
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('module/visite/index', [
            'daftar' => $daftar,
            'dokters' => Dokter::orderBy('nama')->get(['id', 'nama']),
            'filter' => $request->only(['tanggal', 'q']),
        ]);
    }

    /**
     * Catat visite baru.
     */
    public function store(Request $request)
    {
        Gate::authorize('visite.catat');

        $data = $request->validate([
            'pendaftaran_id' => ['nullable', 'integer'],
            'pasien_id' => ['nullable', 'integer'],
            'dokter_id' => ['required', 'integer', 'exists:dokters,id'],
            'tanggal' => ['required', 'date'],
            'jam' => ['nullable', 'date_format:H:i,H:i:s'],
            'catatan' => ['nullable', 'string'],
        ]);

        try {
            $this->layanan->catat($data, $request->user()->id);
        } catch (VisiteException $galat) {
            return back()->with('error', $galat->getMessage());
        }

        return back()->with('success', 'Visite berhasil dicatat.');
    }

    /**
     * Tandai visite selesai.
     */
    public function selesai(Request $request, int $id)
    {
        Gate::authorize('visite.catat');

        try {
            $this->layanan->selesaikan(Visite::findOrFail($id));
        } catch (VisiteException $galat) {
            return back()->with('error', $galat->getMessage());
        }

        return back()->with('success', 'Visite ditandai selesai.');
    }

    /**
     * Batalkan visite.
     */
    public function batal(Request $request, int $id)
    {
        Gate::authorize('visite.catat');

        try {
            $this->layanan->batalkan(Visite::findOrFail($id));
        } catch (VisiteException $galat) {
            return back()->with('error', $galat->getMessage());
        }

        return back()->with('success', 'Visite dibatalkan.');
    }
}
