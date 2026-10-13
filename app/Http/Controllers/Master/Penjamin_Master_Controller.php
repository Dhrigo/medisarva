<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Master\Farmasi\JenisPesertaPenjamin;
use App\Models\Master\Farmasi\MarginPenjaminFarmasi;
use App\Models\Master\Farmasi\PenjaminRuangan;
use App\Models\Module\Master\Data\Umum\Penjamin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Master penjamin farmasi: margin, ruangan, dan jenis peserta.
 *
 * Margin farmasi (satu penjamin satu margin), daftar ruangan kelas rawat
 * penjamin, dan jenis peserta penjamin dikelola terpisah karena tiap bagian
 * memiliki SK penetapan sendiri.
 */
class Penjamin_Master_Controller extends Controller
{
    /**
     * Daftar margin farmasi seluruh penjamin.
     */
    public function marginFarmasiIndex(): Response
    {
        Gate::authorize('master_data.view');

        return Inertia::render('module/master/umum/penjamin/penjamin-master/index', [
            'daftar' => MarginPenjaminFarmasi::query()
                ->with('penjamin')
                ->orderBy('id')
                ->paginate(25),
            'penjamins' => Penjamin::query()->orderBy('nama')->get(['id', 'nama']),
        ]);
    }

    /**
     * Simpan (atau pakai ulang) margin farmasi berdasarkan penjamin.
     */
    public function marginFarmasiStore(Request $request): RedirectResponse
    {
        Gate::authorize('master_data.view');

        $data = $request->validate([
            'penjamin_id' => ['required', 'exists:penjamins,id'],
            'margin_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'nomor_sk' => ['nullable', 'string', 'max:100'],
            'tanggal_sk' => ['nullable', 'date'],
        ]);

        MarginPenjaminFarmasi::updateOrCreate(
            ['penjamin_id' => $data['penjamin_id']],
            $data,
        );

        return redirect()->back()->with('success', 'Margin farmasi penjamin tersimpan.');
    }

    /**
     * Hapus satu margin farmasi.
     */
    public function marginFarmasiDestroy(MarginPenjaminFarmasi $margin): RedirectResponse
    {
        Gate::authorize('master_data.view');

        $margin->delete();

        return redirect()->back()->with('success', 'Margin farmasi penjamin dihapus.');
    }

    /**
     * Daftar ruangan penjamin beserta kelas rawatnya.
     */
    public function penjaminRuanganIndex(): Response
    {
        Gate::authorize('master_data.view');

        return Inertia::render('module/master/umum/penjamin/penjamin-ruangan/index', [
            'daftar' => PenjaminRuangan::query()
                ->with('penjamin')
                ->orderBy('ruangan')
                ->paginate(25),
            'penjamins' => Penjamin::query()->orderBy('nama')->get(['id', 'nama']),
        ]);
    }

    /**
     * Simpan (atau pakai ulang) ruangan penjamin pada kunci uniknya.
     */
    public function penjaminRuanganStore(Request $request): RedirectResponse
    {
        Gate::authorize('master_data.view');

        $data = $request->validate([
            'penjamin_id' => ['required', 'exists:penjamins,id'],
            'ruangan' => ['required', 'string', 'max:120'],
            'kelas_rawat' => ['nullable', 'integer', 'min:0', 'max:255'],
            'nomor_sk' => ['nullable', 'string', 'max:100'],
            'tanggal_sk' => ['nullable', 'date'],
        ]);

        PenjaminRuangan::updateOrCreate(
            ['penjamin_id' => $data['penjamin_id'], 'ruangan' => $data['ruangan'], 'kelas_rawat' => $data['kelas_rawat'] ?? null],
            $data,
        );

        return redirect()->back()->with('success', 'Ruangan penjamin tersimpan.');
    }

    /**
     * Hapus satu ruangan penjamin.
     */
    public function penjaminRuanganDestroy(PenjaminRuangan $ruangan): RedirectResponse
    {
        Gate::authorize('master_data.view');

        $ruangan->delete();

        return redirect()->back()->with('success', 'Ruangan penjamin dihapus.');
    }

    /**
     * Daftar jenis peserta seluruh penjamin.
     */
    public function jenisPesertaIndex(): Response
    {
        Gate::authorize('master_data.view');

        return Inertia::render('module/master/umum/penjamin/jenis-peserta/index', [
            'daftar' => JenisPesertaPenjamin::query()
                ->with('penjamin')
                ->orderBy('jenis')
                ->paginate(25),
            'penjamins' => Penjamin::query()->orderBy('nama')->get(['id', 'nama']),
        ]);
    }

    /**
     * Simpan (atau pakai ulang) jenis peserta penjamin pada kunci uniknya.
     */
    public function jenisPesertaStore(Request $request): RedirectResponse
    {
        Gate::authorize('master_data.view');

        $data = $request->validate([
            'penjamin_id' => ['required', 'exists:penjamins,id'],
            'jenis' => ['required', 'string', 'max:60'],
            'nomor_sk' => ['nullable', 'string', 'max:100'],
            'tanggal_sk' => ['nullable', 'date'],
        ]);

        JenisPesertaPenjamin::updateOrCreate(
            ['penjamin_id' => $data['penjamin_id'], 'jenis' => $data['jenis']],
            $data,
        );

        return redirect()->back()->with('success', 'Jenis peserta penjamin tersimpan.');
    }

    /**
     * Hapus satu jenis peserta penjamin.
     */
    public function jenisPesertaDestroy(JenisPesertaPenjamin $jenisPeserta): RedirectResponse
    {
        Gate::authorize('master_data.view');

        $jenisPeserta->delete();

        return redirect()->back()->with('success', 'Jenis peserta penjamin dihapus.');
    }
}
