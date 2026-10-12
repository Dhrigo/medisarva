<?php

namespace App\Http\Controllers\Gudang;

use App\Exceptions\OpnameException;
use App\Http\Controllers\Controller;
use App\Models\Gudang\GudangStokOpname;
use App\Services\Gudang\LayananOpname;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Stok opname dengan state machine proses -> final.
 *
 * Final membuat mutasi penyesuaian stok; setelah itu opname tidak dapat
 * diubah lagi. Status meniru ENUM MySQL SIMGOS tetapi tetap tipe enum.
 */
class Opname_Controller extends Controller
{
    public function __construct(
        private readonly LayananOpname $opname,
    ) {}

    /**
     * Daftar opname.
     */
    public function index(Request $request)
    {
        Gate::authorize('gudang.opname');

        $daftar = GudangStokOpname::query()
            ->when($request->string('ruang')->isNotEmpty(), fn ($q) => $q->where('ruang', $request->string('ruang')->toString()))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('module/gudang/opname/index', [
            'daftar' => $daftar,
            'filters' => ['ruang' => $request->string('ruang')->toString()],
        ]);
    }

    /**
     * Buat opname baru.
     */
    public function store(Request $request)
    {
        Gate::authorize('gudang.opname_final');

        $data = $request->validate([
            'ruang' => ['required', 'string', 'max:60'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $opname = $this->opname->buat($data['ruang'], $data['catatan'] ?? null, $request->user()->id);
        } catch (OpnameException $galat) {
            return back()->with('error', $galat->getMessage());
        }

        return redirect()
            ->route('gudang.opname.show', $opname)
            ->with('success', "Opname {$opname->id} dibuat.");
    }

    /**
     * Detail opname.
     */
    public function show(GudangStokOpname $gudang_opname)
    {
        Gate::authorize('gudang.opname');

        $barang = DB::table('gudang_stoks')
            ->join('gudang_barangs', 'gudang_barangs.id', '=', 'gudang_stoks.gudang_barang_id')
            ->where('gudang_stoks.ruang', $gudang_opname->ruang)
            ->where('gudang_stoks.stok', '>', 0)
            ->orderBy('gudang_barangs.nama')
            ->get([
                'gudang_stoks.id',
                'gudang_stoks.stok',
                'gudang_stoks.batch',
                'gudang_stoks.masa_berlaku',
                'gudang_barangs.kode as kode_barang',
                'gudang_barangs.nama as nama_barang',
            ]);

        return Inertia::render('module/gudang/opname/show', [
            'opname' => $gudang_opname,
            'barang' => $barang,
        ]);
    }

    /**
     * Finalkan opname: terakhir menjadi mutasi penyesuaian.
     */
    public function finalkan(Request $request, GudangStokOpname $gudang_opname)
    {
        Gate::authorize('gudang.opname_final');

        $seluruh = $request->validate([
            'hasil' => ['required', 'array'],
            'hasil.*.gudang_stok_id' => ['required', 'integer'],
            'hasil.*.qty_hasil' => ['required', 'numeric', 'min:0'],
        ]);

        try {
            $this->opname->finalkan(
                $gudang_opname,
                collect($data['hasil'])->all(),
                $request->user()->id,
            );
        } catch (OpnameException $galat) {
            return back()->with('error', $galat->getMessage());
        }

        return back()->with('success', 'Opname difinalkan; selisih menjadi mutasi penyesuaian stok.');
    }

    /**
     * Batalkan opname.
     */
    public function batalkan(Request $request, GudangStokOpname $gudang_opname)
    {
        Gate::authorize('gudang.opname_final');

        $data = $request->validate([
            'alasan' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        try {
            $this->opname->batalkan($gudang_opname, $data['alasan']);
        } catch (OpnameException $galat) {
            return back()->with('error', $galat->getMessage());
        }

        return back()->with('success', 'Opname dibatalkan.');
    }
}
