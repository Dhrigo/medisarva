<?php

namespace App\Http\Controllers\Prog;

use App\Http\Controllers\Controller;
use App\Models\Prog\StpLaporan;
use App\Models\Prog\StpPenyakit;
use App\Services\Prog\LayananSurveilans;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use RuntimeException;

/**
 * Surveilans STP/SKDR: master penyakit, lapor mingguan, dan daftar alert KLB.
 */
class Surveilans_Controller extends Controller
{
    public function __construct(
        private readonly LayananSurveilans $layanan,
    ) {}

    /**
     * Master penyakit + laporan terbaru minggu berjalan.
     */
    public function index(Request $request)
    {
        Gate::authorize('surveilans.view');

        $tahun = (int) ($request->query('tahun', now()->year));
        $minggu = (int) ($request->query('minggu', now()->weekOfYear));

        return Inertia::render('module/prog/surveilans/index', [
            'penyakits' => StpPenyakit::query()->orderBy('kode')->get(),
            'laporan' => StpLaporan::query()
                ->with('penyakit')
                ->latest('id')
                ->paginate(25)
                ->withQueryString(),
            'alerts' => $this->layanan->daftarAlert($tahun, $minggu),
            'filter' => ['tahun' => $tahun, 'minggu' => $minggu],
        ]);
    }

    /**
     * Tambah master penyakit STP.
     */
    public function penyakitStore(Request $request)
    {
        Gate::authorize('surveilans.create');

        $data = $request->validate([
            'kode' => ['required', 'string', 'max:20', 'unique:stp_penyakits,kode'],
            'nama' => ['required', 'string', 'max:150'],
            'kategori' => ['required', 'string', 'max:40'],
            'klb_ambang' => ['nullable', 'integer', 'min:1'],
        ]);

        StpPenyakit::create($data);

        return back()->with('success', 'Penyakit surveilans berhasil ditambahkan.');
    }

    /**
     * Catat laporan mingguan; KLB dihitung otomatis oleh layanan.
     */
    public function laporStore(Request $request)
    {
        Gate::authorize('surveilans.create');

        $data = $request->validate([
            'penyakit_id' => ['required', 'integer', 'exists:stp_penyakits,id'],
            'tahun' => ['required', 'integer', 'min:2000', 'max:2100'],
            'minggu_ke' => ['required', 'integer', 'min:1', 'max:53'],
            'suspek' => ['nullable', 'integer', 'min:0'],
            'konfirmasi' => ['nullable', 'integer', 'min:0'],
        ]);

        try {
            $this->layanan->laporMingguan($data);
        } catch (RuntimeException $galat) {
            return back()->with('error', $galat->getMessage());
        }

        return back()->with('success', 'Laporan mingguan berhasil dicatat.');
    }

    /**
     * Daftar alert KLB pada tahun + minggu tertentu.
     */
    public function alerts(Request $request)
    {
        Gate::authorize('surveilans.alert');

        $tahun = (int) ($request->query('tahun', now()->year));
        $minggu = (int) ($request->query('minggu', now()->weekOfYear));

        return Inertia::render('module/prog/surveilans/index', [
            'penyakits' => StpPenyakit::query()->orderBy('kode')->get(),
            'laporan' => StpLaporan::query()
                ->with('penyakit')
                ->where('klb', true)
                ->latest('id')
                ->paginate(25)
                ->withQueryString(),
            'alerts' => $this->layanan->daftarAlert($tahun, $minggu),
            'filter' => ['tahun' => $tahun, 'minggu' => $minggu],
        ]);
    }
}
