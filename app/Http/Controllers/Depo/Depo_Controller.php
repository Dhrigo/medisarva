<?php

namespace App\Http\Controllers\Depo;

use App\Exceptions\DepoException;
use App\Http\Controllers\Controller;
use App\Models\Depo\DepoFarmasi;
use App\Services\Depo\LayananDepo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Depo farmasi: daftar depo beserta stoknya sendiri.
 */
class Depo_Controller extends Controller
{
    public function __construct(
        private readonly LayananDepo $layanan,
    ) {}

    /**
     * Daftar depo beserta stok per depo.
     */
    public function index(Request $request)
    {
        Gate::authorize('depo.view');

        return Inertia::render('module/depo/index', [
            'daftar' => DepoFarmasi::with('stoks')->paginate(25),
        ]);
    }

    /**
     * Catat depo farmasi baru.
     */
    public function store(Request $request)
    {
        Gate::authorize('depo.kelola');

        $data = $request->validate([
            'kode' => ['required', 'string', 'max:20', 'unique:depo_farmasis,kode'],
            'nama' => ['required', 'string', 'max:120'],
            'ruang' => ['nullable', 'string', 'max:100'],
        ]);

        DepoFarmasi::create($data);

        return back()->with('success', 'Depo farmasi ditambahkan.');
    }

    /**
     * Tambah stok barang ke satu depo.
     */
    public function tambahStok(Request $request, DepoFarmasi $depo)
    {
        Gate::authorize('depo.kelola');

        $data = $request->validate([
            'kode_barang' => ['required', 'string', 'max:50'],
            'nama_barang' => ['required', 'string', 'max:150'],
            'satuan' => ['nullable', 'string', 'max:20'],
            'qty' => ['required', 'numeric', 'gt:0'],
        ]);

        try {
            $this->layanan->tambahStok($depo->id, $data);
        } catch (DepoException $galat) {
            return back()->with('error', $galat->getMessage());
        }

        return back()->with('success', 'Stok depo ditambahkan.');
    }

    /**
     * Distribusikan stok keluar dari depo.
     */
    public function distribusi(Request $request, DepoFarmasi $depo)
    {
        Gate::authorize('depo.distribusi');

        $data = $request->validate([
            'kode_barang' => ['required', 'string', 'max:50'],
            'qty' => ['required', 'numeric', 'gt:0'],
            'no_rawat' => ['nullable', 'string', 'max:50'],
        ]);

        try {
            $hasil = $this->layanan->distribusi($depo->id, $data);
        } catch (DepoException $galat) {
            return back()->with('error', $galat->getMessage());
        }

        return back()->with('success', "Stok didistribusikan. Sisa: {$hasil['sisa']}.");
    }
}
