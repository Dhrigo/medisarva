<?php

namespace App\Http\Controllers\Sdm;

use App\Http\Controllers\Controller;
use App\Models\Module\SDM\Dokter;
use App\Models\Sdm\Lisensi;
use App\Services\Sdm\LayananLisensi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Lisensi tenaga medis: STR, SIP, SP, SIK.
 *
 * Dokter tanpa STR aktif tidak sah melayani (LayananLisensi::tegakkan);
 * list yang akan berakhir dipakai untuk peringatan sumber days.
 */
class Lisensi_Controller extends Controller
{
    public function __construct(
        private readonly LayananLisensi $layanan,
    ) {}

    public function index(Request $request)
    {
        Gate::authorize('sdm.lisensi');

        $lisensis = Lisensi::query()
            ->with('dokter:id,nama,kode')
            ->when(($dokter = $request->integer('dokter_id')) > 0, fn ($q) => $q->where('dokter_id', $dokter))
            ->orderBy('berakhir')
            ->paginate(25)
            ->withQueryString();

        $berakhirDalam = $this->layanan->berakhirDalam(today(), today()->addMonth());

        return Inertia::render('module/sdm/lisensi/index', [
            'lisensis' => $lisensis,
            'berakhirDalam' => $berakhirDalam->map(fn (Lisensi $l): array => [
                'id' => $l->id,
                'jenis' => $l->jenis,
                'nomor' => $l->nomor,
                'berakhir' => $l->berakhir?->toDateString(),
                'dokter' => $l->dokter?->nama,
            ]),
            'dokters' => Dokter::query()->orderBy('nama')->limit(100)->get(['id', 'nama', 'kode']),
        ]);
    }

    public function store(Request $request)
    {
        Gate::authorize('sdm.lisensi');

        $data = $request->validate([
            'dokter_id' => ['required', 'integer', 'exists:dokters,id'],
            'jenis' => ['required', 'in:str,sip,sp,sik'],
            'nomor' => ['required', 'string', 'max:100'],
            'penerbit' => ['nullable', 'string', 'max:100'],
            'mulai' => ['nullable', 'date'],
            'berakhir' => ['nullable', 'date'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $lisensi = Lisensi::create($data);

        return redirect()->back()->with('success', "Lisensi {$lisensi->nomor} tercatat untuk {$lisensi->dokter?->nama}.");
    }
}
