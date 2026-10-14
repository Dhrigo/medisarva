<?php

namespace App\Http\Controllers\Obstetri;

use App\Enums\Obstetri\CaraPersalinan;
use App\Exceptions\PersalinanException;
use App\Http\Controllers\Controller;
use App\Models\Module\Pemdaftaran\Pendaftaran;
use App\Models\Obstetri\Kelahiran;
use App\Models\Obstetri\Persalinan;
use App\Services\Obstetri\LayananPersalinan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Catatan persalinan dan kelahiran.
 *
 * Meniru SIMGOS dengan menormalisasi kolom kami berbasiskeit nomormu yang
 * dapat diindeks.
 */
class Persalinan_Controller extends Controller
{
    public function __construct(
        private readonly LayananPersalinan $layanan,
    ) {}

    public function index(Request $request)
    {
        Gate::authorize('obstetri.view');

        $persalinans = Persalinan::query()
            ->with(['pasien:id,nama,no_rm', 'kelahirans'])
            ->when($request->integer('pasien_id') > 0, fn ($q) => $q->where('pasien_id', $request->integer('pasien_id')))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('module/obstetri/persalinan/index', [
            'persalinans' => $persalinans,
            'caraPersalinan' => CaraPersalinan::cases(),
            // Picker pendaftaran: pasien terisi otomatis dari pendaftaran terpilih.
            'pendaftarans' => Pendaftaran::query()
                ->with('pasien:id,nama,no_rm')
                ->latest('id')
                ->limit(200)
                ->get(['id', 'nomor_register', 'tanggal_kujungan', 'pasien_id']),
        ]);
    }

    public function store(Request $request)
    {
        Gate::authorize('obstetri.persalinan');

        $data = $request->validate([
            'pendaftaran_id' => ['required', 'integer', 'exists:pendaftarans,id'],
            'cara' => ['required', 'in:spontan,forseps,vacuum,sectio_caesarea'],
            'tanggal_persalinan' => ['required', 'date'],
            'umur_gestasi_minggu' => ['required', 'integer', 'min:20', 'max:42'],
            'penyulit_maternal' => ['nullable', 'string', 'max:191'],
            'penyulit_neonatal' => ['nullable', 'string', 'max:191'],
        ]);

        $hasil = $this->layanan->buat($data, $request->user()->id);

        return back()->with('success', 'Persalinan tersimpan.');
    }

    public function catatKelahiran(Request $request, Persalinan $persalinan)
    {
        Gate::authorize('obstetri.kelahiran');

        $data = $request->validate([
            'nama_bayi' => ['required', 'string', 'max:191'],
            'jenis_kelamin' => ['required', 'in:L,P'],
            'panjang_cm' => ['nullable', 'integer', 'min:20', 'max:100'],
            'berat_gram' => ['nullable', 'integer', 'min:300', 'max:7000'],
            'astat_bayi' => ['nullable', 'string', 'max:10'],
            'nama_ayah' => ['nullable', 'string', 'max:191'],
            'nama_ibu' => ['nullable', 'string', 'max:191'],
        ]);

        try {
            $kelahiran = $this->layanan->catatKelahiran(
                ['persalinan_id' => $persalinan->id, ...$data],
                $request->user()->id,
            );
        } catch (PersalinanException $galat) {
            return back()->with('error', $galat->getMessage());
        }

        return back()->with('success', "Kelahiran {$kelahiran->nama_bayi} tercatat.");
    }
}
