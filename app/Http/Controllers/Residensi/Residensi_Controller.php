<?php

namespace App\Http\Controllers\Residensi;

use App\Http\Controllers\Controller;
use App\Models\Residensi\JadwalResidensi;
use App\Models\Residensi\LogbookResidensi;
use App\Services\Residensi\LayananResidensi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use RuntimeException;

/**
 * Jadwal praktik residen dan verifikasi logbook kegiatan.
 */
class Residensi_Controller extends Controller
{
    public function __construct(
        private readonly LayananResidensi $layanan,
    ) {}

    public function index()
    {
        Gate::authorize('residensi.view');

        return Inertia::render('module/residensi/index', [
            'jadwals' => JadwalResidensi::with(['logbooks'])->latest('id')->paginate(25),
        ]);
    }

    public function store(Request $request)
    {
        Gate::authorize('residensi.create');

        $data = $request->validate([
            'residen_id' => ['required', 'integer'],
            'pembimbing_id' => ['nullable', 'integer'],
            'unit' => ['required', 'string', 'max:100'],
            'tanggal' => ['required', 'date'],
            'status' => ['nullable', 'string', 'max:20'],
        ]);

        try {
            $this->layanan->jadwalkan($data);
        } catch (RuntimeException $galat) {
            return back()->with('error', $galat->getMessage());
        }

        return back()->with('success', 'Jadwal residensi berhasil dibuat.');
    }

    public function verifikasiLogbook(Request $request, int $id)
    {
        Gate::authorize('residensi.verifikasi');

        $logbook = LogbookResidensi::findOrFail($id);

        $this->layanan->verifikasiLogbook($logbook, $request->user()->id);

        return back()->with('success', 'Logbook berhasil diverifikasi.');
    }
}
