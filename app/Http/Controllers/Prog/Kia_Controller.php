<?php

namespace App\Http\Controllers\Prog;

use App\Http\Controllers\Controller;
use App\Models\Prog\KiaRegister;
use App\Services\Prog\LayananKiaKb;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use RuntimeException;

/**
 * Register ibu KIA beserta kunjungan ANC/PNC/bayi/balita.
 */
class Kia_Controller extends Controller
{
    public function __construct(
        private readonly LayananKiaKb $layanan,
    ) {}

    /**
     * Daftar register ibu dengan filter status.
     */
    public function index(Request $request)
    {
        Gate::authorize('kia.view');

        $daftar = KiaRegister::query()
            ->withCount('kunjungans')
            ->when($request->query('status'), fn ($query, $status) => $query->where('status', $status))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('module/prog/kia/index', [
            'daftar' => $daftar,
            'filter' => $request->only(['status']),
        ]);
    }

    /**
     * Daftarkan ibu ke register KIA.
     */
    public function ibuStore(Request $request)
    {
        Gate::authorize('kia.create');

        $data = $request->validate([
            'pasien_id' => ['required', 'integer'],
            'nama_ibu' => ['required', 'string', 'max:150'],
            'hpht' => ['nullable', 'date'],
            'hpl' => ['nullable', 'date'],
            'status' => ['nullable', 'in:hamil,nifas,selesai'],
            'risiko' => ['nullable', 'in:rendah,tinggi'],
        ]);

        try {
            $this->layanan->daftarIbu($data);
        } catch (RuntimeException $galat) {
            return back()->with('error', $galat->getMessage());
        }

        return back()->with('success', 'Ibu berhasil didaftarkan ke KIA.');
    }

    /**
     * Catat kunjungan pada register ibu.
     */
    public function kunjunganStore(Request $request, KiaRegister $kia)
    {
        Gate::authorize('kia.create');

        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'jenis' => ['required', 'in:ANC,PNC,bayi,balita'],
            'bb' => ['nullable', 'numeric'],
            'tb' => ['nullable', 'numeric'],
            'tensi' => ['nullable', 'string', 'max:20'],
            'djj' => ['nullable', 'integer'],
            'keluhan' => ['nullable', 'string'],
            'tindakan' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $this->layanan->catatKunjungan($kia, $data);
        } catch (RuntimeException $galat) {
            return back()->with('error', $galat->getMessage());
        }

        return back()->with('success', 'Kunjungan KIA berhasil dicatat.');
    }
}
