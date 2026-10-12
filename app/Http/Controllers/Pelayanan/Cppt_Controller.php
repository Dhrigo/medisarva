<?php

namespace App\Http\Controllers\Pelayanan;

use App\Exceptions\CpptException;
use App\Http\Controllers\Controller;
use App\Models\Module\Pemdaftaran\Pendaftaran;
use App\Models\Pelayanan\Cppt;
use App\Services\Pelayanan\LayananCppt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * CPPT: catatan perkembangan pasien terintegrasi.
 *
 * Konten final terkunci. Koreksi ditulis sebagai entri baru yang merujuk entri
 * lama, dan verifikasi hanya milik DPJP.
 */
class Cppt_Controller extends Controller
{
    public function __construct(
        private readonly LayananCppt $layanan,
    ) {}

    /**
     * Daftar entri CPPT untuk satu pendaftaran.
     */
    public function index(Request $request)
    {
        Gate::authorize('pelayanan.view');

        $pendaftaranId = $request->integer('pendaftaran_id');

        $entri = Cppt::query()
            ->with(['koreksi'])
            ->when($pendaftaranId > 0, fn ($query) => $query->where('pendaftaran_id', $pendaftaranId))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('module/pelayanan/cppt/index', [
            'entri' => $entri,
            'pendaftaranId' => $pendaftaranId,
            'pendaftarans' => Pendaftaran::query()
                ->with('pasien:id,nama,no_rm')
                ->latest('id')
                ->limit(50)
                ->get(['id', 'pasien_id', 'nomor_register']),
        ]);
    }

    /**
     * Simpan entri baru.
     */
    public function store(Request $request)
    {
        Gate::authorize('pelayanan.soap_dokter');

        $data = $this->validasi($request);

        $this->layanan->simpan($data, $request->user()->id);

        return back()->with('success', 'Entri CPPT tersimpan sebagai draf.');
    }

    /**
     * Ubah entri draf.
     */
    public function update(Request $request, Cppt $cppt)
    {
        $data = $this->validasi($request);

        try {
            $this->layanan->ubah($cppt, $data);
        } catch (CpptException $galat) {
            return back()->with('error', $galat->getMessage());
        }

        return back()->with('success', 'Entri CPPT diperbarui.');
    }

    /**
     * Finalkan entri.
     */
    public function finalkan(Request $request, Cppt $cppt)
    {
        try {
            $this->layanan->finalkan($cppt);
        } catch (CpptException $galat) {
            return back()->with('error', $galat->getMessage());
        }

        return back()->with('success', 'Entri CPPT difinalkan dan terkunci.');
    }

    /**
     * Verifikasi oleh DPJP.
     */
    public function verifikasi(Request $request, Cppt $cppt)
    {
        try {
            $this->layanan->verifikasi($cppt, (int) $request->input('dokter_id', 0));
        } catch (CpptException $galat) {
            return back()->with('error', $galat->getMessage());
        }

        return back()->with('success', 'Entri CPPT diverifikasi oleh DPJP.');
    }

    /**
     * Koreksi entri final dengan entri baru.
     */
    public function koreksi(Request $request, Cppt $cppt)
    {
        Gate::authorize('pelayanan.soap_dokter');

        $data = $this->validasi($request);

        try {
            $this->layanan->koreksi($cppt, $data, $request->user()->id);
        } catch (CpptException $galat) {
            return back()->with('error', $galat->getMessage());
        }

        return back()->with('success', 'Koreksi CPPT tersimpan sebagai entri baru.');
    }

    /**
     * Hapus draf.
     */
    public function destroy(Cppt $cppt)
    {
        if ($cppt->final()) {
            return back()->with('error', 'Entri final tidak dapat dihapus.');
        }

        $cppt->delete();

        return back()->with('success', 'Entri draf dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validasi(Request $request): array
    {
        return $request->validate([
            'pendaftaran_id' => ['required', 'integer', 'exists:pendaftarans,id'],
            'subjektif' => ['nullable', 'string', 'max:5000'],
            'objektif' => ['nullable', 'string', 'max:5000'],
            'asesmen' => ['nullable', 'string', 'max:5000'],
            'rencana' => ['nullable', 'string', 'max:5000'],
        ]);
    }
}
