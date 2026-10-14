<?php

namespace App\Http\Controllers\Icu;

use App\Http\Controllers\Controller;
use App\Models\Icu\IcuPenilaian;
use App\Models\Operasional\LayananKhusus;
use App\Services\Icu\LayananIcuHd;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use RuntimeException;

/**
 * Penilaian ICU memakai ruang intensif master (ICU/HCU/NICU).
 */
class Icu_Controller extends Controller
{
    public function __construct(
        private readonly LayananIcuHd $layanan,
    ) {}

    /**
     * Daftar penilaian beserta ruang intensif yang aktif.
     */
    public function index()
    {
        Gate::authorize('layanan_khusus.view');

        return Inertia::render('module/icu/index', [
            'daftar' => IcuPenilaian::with('layanan:id,jenis,nama_ruang')
                ->orderByDesc('tanggal')
                ->orderByDesc('id')
                ->paginate(25),
            'ruangs' => LayananKhusus::query()
                ->whereIn('jenis', ['ICU', 'HCU', 'NICU'])
                ->where('aktif', true)
                ->orderBy('nama_ruang')
                ->get(['id', 'jenis', 'nama_ruang', 'kapasitas', 'terisi']),
        ]);
    }

    /**
     * Simpan penilaian baru; kategori dihitung server.
     */
    public function store(Request $request)
    {
        Gate::authorize('layanan_khusus.kelola');

        $data = $request->validate([
            'layanan_id' => ['nullable', 'integer', 'exists:layanan_khususes,id'],
            'pasien_id' => ['required', 'integer', 'min:1'],
            'tanggal' => ['required', 'date'],
            'ventilator' => ['nullable', 'boolean'],
            'skor' => ['required', 'integer', 'min:0', 'max:100'],
            'catatan' => ['nullable', 'string'],
        ]);

        try {
            $this->layanan->nilaiIcu($data);
        } catch (RuntimeException $galat) {
            return back()->with('error', $galat->getMessage());
        }

        return back()->with('success', 'Penilaian ICU berhasil disimpan.');
    }
}
