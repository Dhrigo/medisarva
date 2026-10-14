<?php

namespace App\Http\Controllers\Prog;

use App\Http\Controllers\Controller;
use App\Models\Prog\GiziAcuan;
use App\Models\Prog\GiziPenimbangan;
use App\Services\Prog\LayananGiziKesling;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use RuntimeException;

/**
 * Penimbangan balita posyandu beserta acuan tumbuh median.
 */
class Gizi_Controller extends Controller
{
    public function __construct(
        private readonly LayananGiziKesling $layanan,
    ) {}

    /**
     * Daftar 25 penimbangan terbaru beserta seluruh acuan.
     */
    public function index()
    {
        Gate::authorize('gizi.view');

        return Inertia::render('module/prog/gizi/index', [
            'daftar' => GiziPenimbangan::query()->latest('id')->paginate(25),
            'acuans' => GiziAcuan::query()->orderBy('bulan')->get(),
        ]);
    }

    /**
     * Catat penimbangan balita.
     */
    public function store(Request $request)
    {
        return $this->timbang($request);
    }

    /**
     * Catat penimbangan balita; status gizi dihitung layanan.
     */
    public function timbang(Request $request)
    {
        Gate::authorize('gizi.timbang');

        $data = $request->validate([
            'pasien_id' => ['required', 'integer', 'min:1'],
            'tanggal' => ['required', 'date'],
            'umur_bulan' => ['required', 'integer', 'min:0', 'max:60'],
            'jk' => ['required', 'in:L,P'],
            'bb' => ['required', 'numeric', 'gt:0'],
            'tb' => ['nullable', 'numeric', 'gt:0'],
            'petugas' => ['nullable', 'string', 'max:100'],
        ]);

        try {
            $this->layanan->timbang($data);
        } catch (RuntimeException $galat) {
            return back()->with('error', $galat->getMessage());
        }

        return back()->with('success', 'Penimbangan balita berhasil dicatat.');
    }

    /**
     * Simpan atau perbarui acuan median satu bulan usia.
     */
    public function acuanStore(Request $request)
    {
        Gate::authorize('gizi.create');

        $data = $request->validate([
            'bulan' => ['required', 'integer', 'min:0', 'max:60'],
            'bb_median_l' => ['required', 'numeric', 'gt:0'],
            'bb_median_p' => ['required', 'numeric', 'gt:0'],
            'tb_median_l' => ['required', 'numeric', 'gt:0'],
            'tb_median_p' => ['required', 'numeric', 'gt:0'],
        ]);

        $this->layanan->kelolaAcuan($data);

        return back()->with('success', 'Acuan gizi berhasil disimpan.');
    }
}
