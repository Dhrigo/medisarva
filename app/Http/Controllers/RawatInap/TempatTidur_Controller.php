<?php

namespace App\Http\Controllers\RawatInap;

use App\Exceptions\RawatInapException;
use App\Http\Controllers\Controller;
use App\Services\RawatInap\LayananPermintaanTidur;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Antrean dan papan tempat tidur rawat inap.
 *
 * Dua tahap dipisah seperti SIMGOS: rencana klinis (indikasi) itu milik dokter,
 * permintaan tempat tidur milik pelayanan. Layar ini memutar pelayanan.
 */
class TempatTidur_Controller extends Controller
{
    public function __construct(
        private readonly LayananPermintaanTidur $layanan,
    ) {}

    /**
     * Papan kosong dan permintaan yang menunggu.
     */
    public function index(Request $request)
    {
        Gate::authorize('rawat_inap.view');

        return Inertia::render('module/rawat-inap/tempat-tidur/index', [
            'kosong' => $this->layanan->kosong(),
            'jumlahPerJenis' => $this->layanan->jumlahPerJenisRuang(),
            'totalKosong' => $this->layanan->hitungKosong(),
            'permintaan' => DB::table('rawat_inap_permintaan_tempat_tidurs')
                ->leftJoin('pasiens', 'pasiens.id', '=', 'rawat_inap_permintaan_tempat_tidurs.pasien_id')
                ->where('rawat_inap_permintaan_tempat_tidurs.status', 'kosong')
                ->orderByRaw('prioritas DESC')
                ->orderBy('rawat_inap_permintaan_tempat_tidurs.id')
                ->limit(50)
                ->get([
                    'rawat_inap_permintaan_tempat_tidurs.id',
                    'rawat_inap_permintaan_tempat_tidurs.kelas_direncanakan',
                    'rawat_inap_permintaan_tempat_tidurs.kelas_alternatif',
                    'rawat_inap_permintaan_tempat_tidurs.prioritas',
                    'pasiens.nama as nama_pasien',
                ]),
        ]);
    }

    /**
     * Kohirkan permintaan ke tempat tidur kosong.
     */
    public function kohirkan(Request $request)
    {
        Gate::authorize('rawat_inap.planning');

        $data = $request->validate([
            'permintaan_id' => ['required', 'integer', 'exists:rawat_inap_permintaan_tempat_tidurs,id'],
            'tempat_tidur_id' => ['required', 'integer', 'exists:rawat_inap_tempat_tidurs,id'],
        ]);

        try {
            $this->layanan->kohirkan((int) $data['permintaan_id'], (int) $data['tempat_tidur_id'], $request->user()->id);
        } catch (RawatInapException $galat) {
            return back()->with('error', $galat->getMessage());
        }

        return back()->with('success', 'Tempat tidur ditugaskan.');
    }

    /**
     * Lepaskan tempat tidur dari permintaan.
     */
    public function lepas(Request $request)
    {
        Gate::authorize('rawat_inap.mutasi');

        $data = $request->validate([
            'permintaan_id' => ['required', 'integer', 'exists:rawat_inap_permintaan_tempat_tidurs,id'],
            'alasan' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        try {
            $this->layanan->lepas((int) $data['permintaan_id'], $request->user()->id, $data['alasan']);
        } catch (RawatInapException $galat) {
            return back()->with('error', $galat->getMessage());
        }

        return back()->with('success', 'Tempat tidur dilepas dan menjadi kosong.');
    }
}
