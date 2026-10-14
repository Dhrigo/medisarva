<?php

namespace App\Http\Controllers\Prog;

use App\Http\Controllers\Controller;
use App\Models\Prog\PisPkKeluarga;
use App\Services\Prog\LayananPisPk;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use RuntimeException;

/**
 * Keluarga PIS-PK + 12 indikator IKS beserta hitung IKS.
 */
class PisPk_Controller extends Controller
{
    public function __construct(
        private readonly LayananPisPk $layanan,
    ) {}

    /**
     * Daftar keluarga beserta indikatornya.
     */
    public function index()
    {
        Gate::authorize('pis_pk.view');

        $daftar = PisPkKeluarga::query()
            ->with('indikators')
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        $daftar->getCollection()->transform(function (PisPkKeluarga $keluarga): PisPkKeluarga {
            $hasil = $this->layanan->hitungIks((int) $keluarga->id);
            $keluarga->setAttribute('iks', $hasil['iks']);
            $keluarga->setAttribute('kategori', $hasil['kategori']);

            return $keluarga;
        });

        return Inertia::render('module/prog/pispk/index', [
            'daftar' => $daftar,
            'kodeIndikator' => LayananPisPk::KODE_INDIKATOR,
        ]);
    }

    /**
     * Simpan keluarga; idempoten per no_kk.
     */
    public function keluargaStore(Request $request)
    {
        Gate::authorize('pis_pk.create');

        $data = $request->validate([
            'no_kk' => ['required', 'string', 'max:20'],
            'alamat' => ['nullable', 'string'],
            'jml_anggota' => ['nullable', 'integer', 'min:0'],
        ]);

        $this->layanan->simpanKeluarga($data);

        return back()->with('success', 'Keluarga PIS-PK berhasil disimpan.');
    }

    /**
     * Tetapkan satu indikator IKS pada keluarga.
     */
    public function indikatorStore(Request $request)
    {
        Gate::authorize('pis_pk.create');

        $data = $request->validate([
            'keluarga_id' => ['required', 'integer', 'exists:pis_pk_keluargas,id'],
            'kode' => ['required', Rule::in(LayananPisPk::KODE_INDIKATOR)],
            'nilai' => ['required', 'boolean'],
            'berlaku' => ['nullable', 'boolean'],
        ]);

        try {
            $keluarga = PisPkKeluarga::query()->findOrFail((int) $data['keluarga_id']);
            $this->layanan->setIndikator(
                $keluarga,
                (string) $data['kode'],
                (bool) $data['nilai'],
                (bool) ($data['berlaku'] ?? true),
            );
        } catch (RuntimeException $galat) {
            return back()->with('error', $galat->getMessage());
        }

        return back()->with('success', 'Indikator PIS-PK berhasil disimpan.');
    }

    /**
     * Hitung IKS satu keluarga.
     */
    public function hitung(Request $request)
    {
        Gate::authorize('pis_pk.hitung');

        $data = $request->validate([
            'keluarga_id' => ['required', 'integer', 'exists:pis_pk_keluargas,id'],
        ]);

        $hasil = $this->layanan->hitungIks((int) $data['keluarga_id']);

        return back()->with('success', 'IKS keluarga '.$hasil['iks'].'% ('.$hasil['kategori'].').');
    }
}
