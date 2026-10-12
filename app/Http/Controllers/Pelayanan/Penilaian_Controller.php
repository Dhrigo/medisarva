<?php

namespace App\Http\Controllers\Pelayanan;

use App\Enums\JenisSkalaPenilaian;
use App\Http\Controllers\Controller;
use App\Models\Module\Pemdaftaran\Pendaftaran;
use App\Models\Pelayanan\Penilaian;
use App\Services\Pelayanan\LayananPenilaian;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Skala penilaian satu tabel (MDI).
 *
 * Skor tidak pernah diterima dari klient; LayananPenilaian menjumlahkan dari
 * komponen menurut aturan (Morse aktif pertama). UI menerima skor yang
 * selesai sebagai bacaan, bukan masukan.
 */
class Penilaian_Controller extends Controller
{
    public function __construct(
        private readonly LayananPenilaian $layanan,
    ) {}

    public function index(Request $request)
    {
        Gate::authorize('pelayanan.skala_view');

        $penilaians = Penilaian::query()
            ->with('pendaftaran.pasien:id,nama,no_rm')
            ->when(($pilihan = $request->integer('pendaftaran_id')) > 0, fn ($q) => $q->where('pendaftaran_id', $pilihan))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('module/pelayanan/skala/index', [
            'penilaians' => $penilaians,
            'jenis' => array_map(
                fn (JenisSkalaPenilaian $jenis): array => ['value' => $jenis->name, 'label' => $jenis->label()],
                JenisSkalaPenilaian::cases(),
            ),
            'pendaftarans' => Pendaftaran::query()
                ->with('pasien:id,nama,no_rm')
                ->latest('id')
                ->limit(50)
                ->get(['id', 'pasien_id', 'nomor_register']),
        ]);
    }

    public function store(Request $request)
    {
        Gate::authorize('pelayanan.skala_create');

        $data = $request->validate([
            'pendaftaran_id' => ['required', 'integer', 'exists:pendaftarans,id'],
            'jenis' => ['required', 'in:'.implode(',', array_map(fn (JenisSkalaPenilaian $j): string => $j->name, JenisSkalaPenilaian::cases()))],
            'komponen' => ['required', 'array'],
            'komponen.*' => ['integer'],
            'kesimpulan' => ['nullable', 'string', 'max:250'],
        ]);

        $pendaftaran = Pendaftaran::findOrFail($data['pendaftaran_id']);

        $penilaian = $this->layanan->catat(
            $pendaftaran,
            JenisSkalaPenilaian::from($data['jenis']),
            $data['komponen'],
            $data['kesimpulan'] ?? null,
            (int) $request->user()->id,
        );

        return redirect()->back()->with(
            'success',
            $penilaian->skor === null
                ? "Penilaian {$penilaian->jenis_skala} disimpan (skala ini belum punya aturan skor otomatis)."
                : "Penilaian {$penilaian->jenis_skala} disimpan dengan skor {$penilaian->skor}.",
        );
    }
}
