<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Master\Paket\Paket;
use App\Models\Module\Master\Data\Medis\Tindakan;
use App\Services\Paket\LayananPaket;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Pengelolaan paket layanan pada master data.
 *
 * Total paket dihitung dari rincian detil dan distribusi tarif dibatasi
 * hingga 100 persen; angka tidak boleh dikarang dari halaman ini.
 */
class Paket_Controller extends Controller
{
    public function __construct(
        private readonly LayananPaket $layanan,
    ) {}

    public function index()
    {
        Gate::authorize('master_data.view');

        return Inertia::render('module/master/medis/paket/index', [
            'daftar' => Paket::with(['detils', 'distribusis'])->latest('id')->paginate(25),
            'tindakans' => Tindakan::query()->orderBy('nama')->limit(200)->get(['id', 'nama']),
        ]);
    }

    public function store(Request $request)
    {
        Gate::authorize('master_data.medis');

        $data = $request->validate([
            'nama' => 'required|string|max:150',
            'deskripsi' => 'nullable|string',
        ]);

        $this->layanan->buat($data, auth()->id());

        return redirect()->back()->with('success', 'Paket berhasil dibuat');
    }

    public function tambahDetil(Request $request, Paket $paket)
    {
        Gate::authorize('master_data.medis');

        $data = $request->validate([
            'jenis' => 'required|in:tindakan,farmasi,akomodasi,alat,lainnya',
            'tindakan_id' => 'nullable|exists:tindakans,id',
            'label' => 'nullable|string|max:150',
            'qty' => 'required|integer|min:1',
            'harga' => 'required|numeric|gt:0',
            'nomor_sk' => 'nullable|string',
            'tanggal_sk' => 'nullable|date',
        ]);

        $this->layanan->tambahDetil($paket, $data, auth()->id());

        return redirect()->back()->with('success', 'Detil paket berhasil ditambahkan');
    }

    public function distribusiStore(Request $request, Paket $paket)
    {
        Gate::authorize('master_data.medis');

        $data = $request->validate([
            'jenis' => 'required|string|max:40',
            'persen' => 'required|numeric|min:0|max:100',
            'nomor_sk' => 'nullable|string',
            'tanggal_sk' => 'nullable|date',
        ]);

        $this->layanan->tambahDistribusi(
            $paket,
            $data['jenis'],
            (float) $data['persen'],
            $data['nomor_sk'] ?? null,
            filled($data['tanggal_sk'] ?? null) ? Carbon::parse($data['tanggal_sk']) : null,
        );

        return redirect()->back()->with('success', 'Distribusi paket berhasil ditambahkan');
    }

    public function nonaktifkan(Paket $paket)
    {
        Gate::authorize('master_data.medis');

        $this->layanan->nonaktifkan($paket);

        return redirect()->back()->with('success', 'Paket berhasil dinonaktifkan');
    }
}
