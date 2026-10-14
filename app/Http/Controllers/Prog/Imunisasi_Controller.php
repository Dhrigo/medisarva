<?php

namespace App\Http\Controllers\Prog;

use App\Http\Controllers\Controller;
use App\Models\Prog\ImunisasiJadwal;
use App\Models\Prog\ImunisasiRiwayat;
use App\Services\Prog\LayananImunisasi;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use RuntimeException;

/**
 * Imunisasi: riwayat pemberian vaksin dan jadwal IDAI 2024.
 */
class Imunisasi_Controller extends Controller
{
    public function __construct(
        private readonly LayananImunisasi $layanan,
    ) {}

    public function index()
    {
        Gate::authorize('imunisasi.view');

        return Inertia::render('module/prog/imunisasi/index', [
            'riwayat' => ImunisasiRiwayat::with('jadwal')->latest('id')->paginate(25)->withQueryString(),
            'jadwals' => ImunisasiJadwal::query()->orderBy('usia_bulan_min')->orderBy('vaksin')->orderBy('dosis_ke')->get(),
        ]);
    }

    public function store(Request $request)
    {
        Gate::authorize('imunisasi.create');

        $data = $request->validate([
            'pasien_id' => ['required', 'integer', 'min:1'],
            'jadwal_id' => ['nullable', 'integer', 'exists:imunisasi_jadwals,id'],
            'vaksin' => ['required', 'string', 'max:40'],
            'dosis_ke' => ['required', 'integer', 'min:0'],
            'tanggal' => ['required', 'date'],
            'usia_bulan' => ['nullable', 'integer', 'min:0'],
            'merk' => ['nullable', 'string', 'max:100'],
            'no_batch' => ['nullable', 'string', 'max:50'],
            'tempat' => ['nullable', 'string', 'max:100'],
            'petugas' => ['nullable', 'string', 'max:100'],
            'reaksi' => ['nullable', 'string'],
        ]);

        try {
            $this->layanan->catatRiwayat($data);
        } catch (RuntimeException $galat) {
            return back()->with('error', $galat->getMessage());
        }

        return back()->with('success', 'Riwayat imunisasi berhasil dicatat.');
    }

    public function jadwalStore(Request $request)
    {
        Gate::authorize('imunisasi.jadwal');

        $data = $request->validate([
            'vaksin' => ['required', 'string', 'max:40'],
            'dosis_ke' => ['required', 'integer', 'min:0'],
            'usia_bulan_min' => ['required', 'integer', 'min:0'],
            'combo_grup' => ['nullable', 'string', 'max:40'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $this->layanan->tambahJadwal($data);
        } catch (RuntimeException $galat) {
            return back()->with('error', $galat->getMessage());
        } catch (QueryException $galat) {
            return back()->with('error', 'Jadwal vaksin dan dosis tersebut sudah ada.');
        }

        return back()->with('success', 'Jadwal imunisasi berhasil ditambahkan.');
    }
}
