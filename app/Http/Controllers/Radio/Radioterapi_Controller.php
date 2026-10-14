<?php

namespace App\Http\Controllers\Radio;

use App\Http\Controllers\Controller;
use App\Models\Radio\RadioterapiJadwal;
use App\Services\Radio\LayananRadioterapi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use RuntimeException;

/**
 * Jadwal fraksi radioterapi (+ kedokteran nuklir).
 */
class Radioterapi_Controller extends Controller
{
    public function __construct(
        private readonly LayananRadioterapi $layanan,
    ) {}

    public function index()
    {
        Gate::authorize('radioterapi.view');

        return Inertia::render('module/radioterapi/index', [
            'daftar' => RadioterapiJadwal::query()->latest('id')->paginate(25),
        ]);
    }

    public function store(Request $request)
    {
        Gate::authorize('radioterapi.jadwal');

        $data = $request->validate([
            'pasien_id' => ['required', 'integer', 'min:1'],
            'tanggal' => ['required', 'date'],
            'fraksi_ke' => ['required', 'integer', 'min:1'],
            'dosis_gray' => ['required', 'numeric', 'gt:0'],
            'jenis' => ['required', 'in:eksternal,braki,nuklir'],
            'catatan' => ['nullable', 'string'],
        ]);

        try {
            $this->layanan->jadwalkan($data);
        } catch (RuntimeException $galat) {
            return back()->with('error', $galat->getMessage());
        }

        return back()->with('success', 'Jadwal radioterapi berhasil dibuat.');
    }

    public function selesai(int $id)
    {
        Gate::authorize('radioterapi.jadwal');

        try {
            $this->layanan->selesaikan(RadioterapiJadwal::findOrFail($id));
        } catch (RuntimeException $galat) {
            return back()->with('error', $galat->getMessage());
        }

        return back()->with('success', 'Fraksi radioterapi ditandai selesai.');
    }

    public function batal(int $id)
    {
        Gate::authorize('radioterapi.jadwal');

        try {
            $this->layanan->batalkan(RadioterapiJadwal::findOrFail($id));
        } catch (RuntimeException $galat) {
            return back()->with('error', $galat->getMessage());
        }

        return back()->with('success', 'Jadwal radioterapi dibatalkan.');
    }
}
