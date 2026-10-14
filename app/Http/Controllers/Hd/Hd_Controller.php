<?php

namespace App\Http\Controllers\Hd;

use App\Http\Controllers\Controller;
use App\Models\Hd\HdJadwal;
use App\Models\Operasional\LayananKhusus;
use App\Services\Icu\LayananIcuHd;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use RuntimeException;

/**
 * Jadwal hemodialisa memakai ruang HD master.
 */
class Hd_Controller extends Controller
{
    public function __construct(
        private readonly LayananIcuHd $layanan,
    ) {}

    /**
     * Daftar jadwal beserta ruang HD yang aktif.
     */
    public function index()
    {
        Gate::authorize('layanan_khusus.view');

        return Inertia::render('module/hd/index', [
            'daftar' => HdJadwal::with('layanan:id,jenis,nama_ruang')
                ->orderByDesc('tanggal')
                ->orderByDesc('id')
                ->paginate(25),
            'ruangs' => LayananKhusus::query()
                ->where('jenis', 'HD')
                ->where('aktif', true)
                ->orderBy('nama_ruang')
                ->get(['id', 'jenis', 'nama_ruang', 'kapasitas', 'terisi']),
        ]);
    }

    /**
     * Jadwalkan sesi HD baru.
     */
    public function store(Request $request)
    {
        Gate::authorize('layanan_khusus.kelola');

        $data = $request->validate([
            'pasien_id' => ['required', 'integer', 'min:1'],
            'layanan_id' => ['nullable', 'integer', 'exists:layanan_khususes,id'],
            'tanggal' => ['required', 'date'],
            'sesi' => ['required', 'integer', 'min:1', 'max:3'],
            'catatan' => ['nullable', 'string'],
        ]);

        try {
            $this->layanan->jadwalkanHd($data);
        } catch (RuntimeException $galat) {
            return back()->with('error', $galat->getMessage());
        }

        return back()->with('success', 'Jadwal HD berhasil dibuat.');
    }

    /**
     * Tandai jadwal HD selesai.
     */
    public function selesai(Request $request, HdJadwal $hd)
    {
        Gate::authorize('layanan_khusus.kelola');

        try {
            $this->layanan->selesaikanHd($hd);
        } catch (RuntimeException $galat) {
            return back()->with('error', $galat->getMessage());
        }

        return back()->with('success', 'Jadwal HD ditandai selesai.');
    }

    /**
     * Batalkan jadwal HD.
     */
    public function batal(Request $request, HdJadwal $hd)
    {
        Gate::authorize('layanan_khusus.kelola');

        try {
            $this->layanan->batalkanHd($hd);
        } catch (RuntimeException $galat) {
            return back()->with('error', $galat->getMessage());
        }

        return back()->with('success', 'Jadwal HD dibatalkan.');
    }
}
