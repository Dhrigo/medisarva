<?php

namespace App\Http\Controllers\Pelayanan;

use App\Enums\JenisSurat;
use App\Http\Controllers\Controller;
use App\Models\Module\Pemdaftaran\Pendaftaran;
use App\Models\Pelayanan\Surat;
use App\Services\Pelayanan\LayananSurat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Surat medis: sakit, sehat, kelahiran, opname, dan lembar transfer.
 *
 * N-99: satu tabel MDI dengan detail yang wajib menurut jenis. Aturan di
 * `LayananSurat`: satu surat per jenis per kunjungan; surat sakit tidak
 * menerima jumlah hari nol/negatif.
 */
class Surat_Controller extends Controller
{
    public function __construct(
        private readonly LayananSurat $layanan,
    ) {}

    public function index(Request $request)
    {
        Gate::authorize('surat.view');

        $surats = Surat::query()
            ->with('pendaftaran.pasien:id,nama,no_rm')
            ->when(($pilihan = $request->integer('pendaftaran_id')) > 0, fn ($q) => $q->where('pendaftaran_id', $pilihan))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('module/pelayanan/surat/index', [
            'surats' => $surats,
            'jenis' => array_map(
                fn (JenisSurat $jenis): array => ['value' => $jenis->value, 'label' => $jenis->label()],
                JenisSurat::cases(),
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
        Gate::authorize('surat.terbitkan');

        $data = $request->validate([
            'pendaftaran_id' => ['required', 'integer', 'exists:pendaftarans,id'],
            'jenis' => ['required', 'in:'.implode(',', array_map(fn (JenisSurat $j): string => $j->value, JenisSurat::cases()))],
            'detail' => ['required', 'array'],
            'detail.mulai' => ['nullable', 'date'],
            'detail.jumlah_hari' => ['nullable', 'integer'],
            'detail.diagnosis' => ['nullable', 'string', 'max:250'],
            'detail.kesimpulan' => ['nullable', 'string', 'max:250'],
            'detail.tanggal_lahir' => ['nullable', 'date'],
            'detail.jenis_kelamin_bayi' => ['nullable', 'in:L,P'],
            'detail.induk' => ['nullable', 'string', 'max:120'],
            'detail.tujuan' => ['nullable', 'string', 'max:150'],
            'detail.kondisi_pindah' => ['nullable', 'string', 'max:250'],
        ]);

        $pendaftaran = Pendaftaran::findOrFail($data['pendaftaran_id']);

        $surat = $this->layanan->terbitkan($pendaftaran, JenisSurat::from($data['jenis']), $data['detail'], (int) $request->user()->id);

        return redirect()->back()->with('success', "Surat {$surat->nomor} diterbitkan.");
    }
}
