<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Module\Master\Data\Medis\Spesialis;
use App\Models\Module\Master\Data\Medis\Subspesialis;
use App\Models\Module\SDM\Dokter;
use App\Services\Master\LayananSubspesialis;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use RuntimeException;

/**
 * Pemetaan dokter ke subspesialis pada master data medis.
 *
 * Baca butuh master_data.view; pasang/lepas butuh master_data.medis.
 * Halaman Inertia dipakai bersama pengelola subspesialis modul medis,
 * sehingga properti subspesialis + spesialis tetap dikirim untuk kompatibilitas.
 */
class Subspesialis_Controller extends Controller
{
    public function __construct(
        private readonly LayananSubspesialis $layanan,
    ) {}

    public function index()
    {
        Gate::authorize('master_data.view');

        $daftar = Subspesialis::with('spesialis')->orderBy('nama')->paginate(25);

        $jumlah = DB::table('dokter_subspesialis')
            ->selectRaw('subspesialis_id, count(*) as agregat')
            ->groupBy('subspesialis_id')
            ->pluck('agregat', 'subspesialis_id');

        $daftar->getCollection()->transform(function (Subspesialis $baris) use ($jumlah): Subspesialis {
            $baris->setAttribute('dokters_count', (int) ($jumlah[$baris->id] ?? 0));

            return $baris;
        });

        return Inertia::render('module/master/medis/subspesialis/index', [
            'daftar' => $daftar,
            'subspesialis' => Subspesialis::with('spesialis')->orderBy('nama')->get(),
            'spesialis' => Spesialis::orderBy('nama')->get(['id', 'nama', 'kode']),
            'dokters' => Dokter::orderBy('nama')->limit(200)->get(['id', 'nama']),
        ]);
    }

    public function pasang(Request $request)
    {
        Gate::authorize('master_data.medis');

        $data = $request->validate([
            'dokter_id' => 'required|integer',
            'subspesialis_id' => 'required|integer',
            'utama' => 'nullable|boolean',
        ]);

        try {
            $this->layanan->pasang(
                (int) $data['dokter_id'],
                (int) $data['subspesialis_id'],
                (bool) ($data['utama'] ?? false),
            );
        } catch (RuntimeException $galat) {
            return redirect()->back()->withErrors(['msg' => $galat->getMessage()]);
        }

        return redirect()->back()->with('success', 'Dokter berhasil dipasang ke subspesialis');
    }

    public function lepas(Request $request)
    {
        Gate::authorize('master_data.medis');

        $data = $request->validate([
            'dokter_id' => 'required|integer',
            'subspesialis_id' => 'required|integer',
        ]);

        $this->layanan->lepas((int) $data['dokter_id'], (int) $data['subspesialis_id']);

        return redirect()->back()->with('success', 'Dokter berhasil dilepas dari subspesialis');
    }
}
