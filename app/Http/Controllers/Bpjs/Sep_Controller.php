<?php

namespace App\Http\Controllers\Bpjs;

use App\Exceptions\SepException;
use App\Http\Controllers\Controller;
use App\Models\Bpjs\Sep;
use App\Services\Bpjs\LayananSep;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * SEP BPJS: daftar, terbit, ubah, dan hapus (lunak).
 */
class Sep_Controller extends Controller
{
    public function __construct(
        private readonly LayananSep $layanan,
    ) {}

    /**
     * Daftar SEP dengan saring kata kunci.
     */
    public function index(Request $request)
    {
        Gate::authorize('sep.view');

        $cari = trim((string) $request->query('q', ''));

        $daftar = Sep::query()
            ->when($cari !== '', fn ($query) => $query->where(fn ($bagian) => $bagian
                ->where('no_sep', 'like', "%{$cari}%")
                ->orWhere('nama_pasien', 'like', "%{$cari}%")
                ->orWhere('no_kartu', 'like', "%{$cari}%")))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('module/sep/index', [
            'daftar' => $daftar,
            'saring' => ['q' => $cari],
        ]);
    }

    /**
     * Terbitkan SEP baru.
     */
    public function store(Request $request)
    {
        Gate::authorize('sep.terbit');

        $data = $this->validasi($request);

        try {
            $this->layanan->terbitkan($data, $request->user()->id);
        } catch (SepException $galat) {
            return back()->with('error', $galat->getMessage());
        }

        return back()->with('success', 'SEP berhasil diterbitkan.');
    }

    /**
     * Ubah SEP yang belum dihapus.
     */
    public function update(Request $request, Sep $sep)
    {
        Gate::authorize('sep.update');

        $data = $this->validasi($request, $sep->id);

        try {
            $this->layanan->perbarui($sep, $data);
        } catch (SepException $galat) {
            return back()->with('error', $galat->getMessage());
        }

        return back()->with('success', 'SEP diperbarui.');
    }

    /**
     * Hapuskan SEP: set status menjadi hapus.
     */
    public function destroy(Sep $sep)
    {
        Gate::authorize('sep.hapus');

        try {
            $this->layanan->hapuskan($sep);
        } catch (SepException $galat) {
            return back()->with('error', $galat->getMessage());
        }

        return back()->with('success', 'SEP dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validasi(Request $request, ?int $kecualiId = null): array
    {
        return $request->validate([
            'no_sep' => ['required', 'string', 'max:20', 'unique:bpjs_seps,no_sep,'.$kecualiId],
            'no_kartu' => ['required', 'string', 'size:16'],
            'no_rm' => ['nullable', 'string', 'max:20'],
            'nama_pasien' => ['required', 'string', 'max:150'],
            'tanggal_sep' => ['required', 'date'],
            'jenis_pelayanan' => ['required', 'in:ranap,rajal'],
            'kelas_rawat' => ['nullable', 'string', 'max:10'],
            'kode_diagnosa' => ['nullable', 'string', 'max:10'],
            'kode_poli' => ['nullable', 'string', 'max:10'],
            'kode_dokter' => ['nullable', 'string', 'max:20'],
            'catatan' => ['nullable', 'string'],
        ]);
    }
}
