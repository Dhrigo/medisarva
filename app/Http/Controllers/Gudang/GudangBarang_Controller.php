<?php

namespace App\Http\Controllers\Gudang;

use App\Exceptions\StokApotekTidakCukupException;
use App\Http\Controllers\Controller;
use App\Models\Gudang\GudangBarang;
use App\Services\Gudang\LayananPemakaianBhp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Master barang dan pengeluaran gudang.
 */
class GudangBarang_Controller extends Controller
{
    public function __construct(
        private readonly LayananPemakaianBhp $pemakaian,
    ) {}

    /**
     * Daftar master barang.
     */
    public function index(Request $request)
    {
        Gate::authorize('gudang.view');

        $daftar = GudangBarang::query()
            ->when($request->string('cari')->isNotEmpty(), fn ($q) => $q->where(function ($q) use ($request): void {
                $teks = $request->string('cari')->toString();
                $q->where('nama', 'like', "%{$teks}%")->orWhere('kode', 'like', "%{$teks}%");
            }))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('module/gudang/barang/index', [
            'daftar' => $daftar,
            'filters' => ['cari' => $request->string('cari')->toString()],
        ]);
    }

    /**
     * Simpan master barang.
     */
    public function store(Request $request)
    {
        Gate::authorize('gudang.barang');

        $data = $request->validate([
            'kode' => ['required', 'string', 'max:30', 'unique:gudang_barangs,kode'],
            'nama' => ['required', 'string', 'max:191'],
            'kategori' => ['nullable', 'string', 'max:20'],
            'satuan' => ['nullable', 'string', 'max:20'],
            'formularium' => ['nullable', 'integer', 'min:0', 'max:3'],
            'aktif' => ['boolean'],
        ]);

        GudangBarang::create($data);

        return back()->with('success', 'Barang gudang berhasil disimpan.');
    }

    /**
     * Ubah master barang.
     */
    public function update(Request $request, GudangBarang $gudang_barang)
    {
        Gate::authorize('gudang.barang');

        $data = $request->validate([
            'kode' => ['required', 'string', 'max:30', 'unique:gudang_barangs,kode,'.$gudang_barang->id],
            'nama' => ['required', 'string', 'max:191'],
            'kategori' => ['nullable', 'string', 'max:20'],
            'satuan' => ['nullable', 'string', 'max:20'],
            'formularium' => ['nullable', 'integer', 'min:0', 'max:3'],
            'aktif' => ['boolean'],
        ]);

        $gudang_barang->update($data);

        return back()->with('success', 'Barang gudang diperbarui.');
    }

    /**
     * Daftar mutasi ledger untuk satu barang.
     */
    public function mutasi(Request $request, GudangBarang $gudang_barang)
    {
        Gate::authorize('gudang.view');

        $barang = $gudang_barang;

        $mutasi = MutasiStok::query()
            ->with('stok')
            ->where('gudang_barang_id', $barang->id)
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('module/gudang/barang/mutasi', [
            'barang' => $barang,
            'mutasi' => $mutasi,
        ]);
    }

    /**
     * Uji pengeluaran lewat layanan BHP; hasilnya mutasi ledger.
     */
    public function keluarkan(Request $request)
    {
        Gate::authorize('gudang.pengiriman');

        $data = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.kode' => ['required', 'string', 'max:30'],
            'items.*.qty' => ['required', 'numeric', 'gt:0'],
            'pendaftaran_id' => ['nullable', 'integer'],
            'ruang' => ['nullable', 'string', 'max:60'],
        ]);

        $kebutuhan = collect($data['items'])
            ->mapWithKeys(fn ($item, $k): array => [$item['kode'] => (float) $item['qty']])
            ->all();

        try {
            $mutasi = $this->pemakaian->keluarkan(
                $kebutuhan,
                $data['pendaftaran_id'] ?? null,
                $data['ruang'] ?? null,
                $request->user()->id,
            );
        } catch (StokApotekTidakCukupException $galat) {
            return back()->with('error', $galat->getMessage());
        }

        return back()->with('success', 'Barang keluar: '.count($mutasi).' mutasi ledger.');
    }
}
