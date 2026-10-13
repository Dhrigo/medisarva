<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Master\MatriksTarif\TarifAdministrasi;
use App\Models\Master\MatriksTarif\TarifFarmasiKelas;
use App\Models\Master\MatriksTarif\TarifO2;
use App\Models\Master\MatriksTarif\TarifRuang;
use App\Models\Master\MatriksTarif\TarifTindakan;
use App\Models\Module\Master\Data\Medis\Tindakan;
use App\Models\Module\Master\Data\Umum\Penjamin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Matriks tarif rumah tangga: tindakan, administrasi, ruang, oksigen, farmasi.
 *
 * Setiap bagian bekerja pada satu tabel tarif dengan kunci unik masing-masing,
 * sehingga penyimpanan bersifat idempoten (baris lama diperbarui, bukan
 * diduplikasi). Baca butuh master_data.view; tulis/hapus butuh master_data.medis.
 */
class Tarif_Controller extends Controller
{
    /**
     * Daftar tarif tindakan dengan filter nama tindakan.
     */
    public function tindakanIndex(Request $request)
    {
        Gate::authorize('master_data.view');

        $cari = trim((string) $request->query('q', ''));

        $daftar = TarifTindakan::query()
            ->with(['tindakan', 'penjamin'])
            ->when($cari !== '', function ($query) use ($cari): void {
                $query->whereHas('tindakan', function ($sub) use ($cari): void {
                    $sub->where('nama', 'like', '%'.$cari.'%');
                });
            })
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('module/master/medis/tarif/tindakan', [
            'daftar' => $daftar,
            'tindakans' => Tindakan::orderBy('nama')->limit(200)->get(['id', 'nama']),
            'penjamins' => Penjamin::orderBy('nama')->get(['id', 'nama']),
        ]);
    }

    /**
     * Simpan tarif tindakan pada kunci unik tindakan + kelas + penjamin.
     */
    public function tindakanStore(Request $request)
    {
        Gate::authorize('master_data.medis');

        $data = $request->validate([
            'tindakan_id' => ['required', 'exists:tindakans,id'],
            'kelas_rawat' => ['nullable', 'in:1,2,3'],
            'penjamin_id' => ['nullable', 'exists:penjamins,id'],
            'tarif' => ['required', 'numeric', 'gt:0'],
            'nomor_sk' => ['nullable', 'string', 'max:100'],
            'tanggal_sk' => ['nullable', 'date'],
        ]);

        TarifTindakan::updateOrCreate(
            [
                'tindakan_id' => $data['tindakan_id'],
                'kelas_rawat' => $data['kelas_rawat'] ?? null,
                'penjamin_id' => $data['penjamin_id'] ?? null,
            ],
            [
                'tarif' => $data['tarif'],
                'nomor_sk' => $data['nomor_sk'] ?? null,
                'tanggal_sk' => $data['tanggal_sk'] ?? null,
            ],
        );

        return redirect()->back()->with('success', 'Tarif tindakan disimpan.');
    }

    /**
     * Hapus tarif tindakan.
     */
    public function tindakanDestroy(TarifTindakan $tarif)
    {
        Gate::authorize('master_data.medis');

        $tarif->delete();

        return redirect()->back()->with('success', 'Tarif tindakan dihapus.');
    }

    /**
     * Daftar tarif administrasi.
     */
    public function administrasiIndex(Request $request)
    {
        Gate::authorize('master_data.view');

        $daftar = TarifAdministrasi::query()
            ->when(trim((string) $request->query('q', '')) !== '', function ($query) use ($request): void {
                $query->where('kategori', 'like', '%'.trim((string) $request->query('q')).'%');
            })
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('module/master/medis/tarif/administrasi', [
            'daftar' => $daftar,
        ]);
    }

    /**
     * Simpan tarif administrasi pada kunci unik kategori.
     */
    public function administrasiStore(Request $request)
    {
        Gate::authorize('master_data.medis');

        $data = $request->validate([
            'kategori' => ['required', 'string', 'max:60'],
            'tarif' => ['required', 'numeric', 'gt:0'],
            'nomor_sk' => ['nullable', 'string', 'max:100'],
            'tanggal_sk' => ['nullable', 'date'],
        ]);

        TarifAdministrasi::updateOrCreate(
            ['kategori' => $data['kategori']],
            [
                'tarif' => $data['tarif'],
                'nomor_sk' => $data['nomor_sk'] ?? null,
                'tanggal_sk' => $data['tanggal_sk'] ?? null,
            ],
        );

        return redirect()->back()->with('success', 'Tarif administrasi disimpan.');
    }

    /**
     * Hapus tarif administrasi.
     */
    public function administrasiDestroy(TarifAdministrasi $tarif)
    {
        Gate::authorize('master_data.medis');

        $tarif->delete();

        return redirect()->back()->with('success', 'Tarif administrasi dihapus.');
    }

    /**
     * Daftar tarif ruangan.
     */
    public function ruangIndex(Request $request)
    {
        Gate::authorize('master_data.view');

        $daftar = TarifRuang::query()
            ->when(trim((string) $request->query('q', '')) !== '', function ($query) use ($request): void {
                $query->where('ruangan', 'like', '%'.trim((string) $request->query('q')).'%');
            })
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('module/master/medis/tarif/ruang', [
            'daftar' => $daftar,
        ]);
    }

    /**
     * Simpan tarif ruangan pada kunci unik ruangan + kelas.
     */
    public function ruangStore(Request $request)
    {
        Gate::authorize('master_data.medis');

        $data = $request->validate([
            'ruangan' => ['required', 'string', 'max:60'],
            'kelas_rawat' => ['nullable', 'in:1,2,3'],
            'tarif_hari' => ['required', 'numeric', 'gt:0'],
            'nomor_sk' => ['nullable', 'string', 'max:100'],
            'tanggal_sk' => ['nullable', 'date'],
        ]);

        TarifRuang::updateOrCreate(
            [
                'ruangan' => $data['ruangan'],
                'kelas_rawat' => $data['kelas_rawat'] ?? null,
            ],
            [
                'tarif_hari' => $data['tarif_hari'],
                'nomor_sk' => $data['nomor_sk'] ?? null,
                'tanggal_sk' => $data['tanggal_sk'] ?? null,
            ],
        );

        return redirect()->back()->with('success', 'Tarif ruangan disimpan.');
    }

    /**
     * Hapus tarif ruangan.
     */
    public function ruangDestroy(TarifRuang $tarif)
    {
        Gate::authorize('master_data.medis');

        $tarif->delete();

        return redirect()->back()->with('success', 'Tarif ruangan dihapus.');
    }

    /**
     * Daftar tarif oksigen.
     */
    public function o2Index(Request $request)
    {
        Gate::authorize('master_data.view');

        $daftar = TarifO2::query()
            ->when(trim((string) $request->query('q', '')) !== '', function ($query) use ($request): void {
                $query->where('jenis', 'like', '%'.trim((string) $request->query('q')).'%');
            })
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('module/master/medis/tarif/o2', [
            'daftar' => $daftar,
        ]);
    }

    /**
     * Simpan tarif oksigen pada kunci unik jenis.
     */
    public function o2Store(Request $request)
    {
        Gate::authorize('master_data.medis');

        $data = $request->validate([
            'jenis' => ['required', 'in:nasal_kateter,mask_dewasa,mask_anak,t_tengah,niva'],
            'tarif_per_jam' => ['required', 'numeric', 'gt:0'],
            'tarif_per_hari' => ['nullable', 'numeric', 'gt:0'],
            'nomor_sk' => ['nullable', 'string', 'max:100'],
            'tanggal_sk' => ['nullable', 'date'],
        ]);

        TarifO2::updateOrCreate(
            ['jenis' => $data['jenis']],
            [
                'tarif_per_jam' => $data['tarif_per_jam'],
                'tarif_per_hari' => $data['tarif_per_hari'] ?? null,
                'nomor_sk' => $data['nomor_sk'] ?? null,
                'tanggal_sk' => $data['tanggal_sk'] ?? null,
            ],
        );

        return redirect()->back()->with('success', 'Tarif oksigen disimpan.');
    }

    /**
     * Hapus tarif oksigen.
     */
    public function o2Destroy(TarifO2 $tarif)
    {
        Gate::authorize('master_data.medis');

        $tarif->delete();

        return redirect()->back()->with('success', 'Tarif oksigen dihapus.');
    }

    /**
     * Daftar margin farmasi per penjamin.
     */
    public function farmasiIndex(Request $request)
    {
        Gate::authorize('master_data.view');

        $daftar = TarifFarmasiKelas::query()
            ->with('penjamin')
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('module/master/medis/tarif/farmasi', [
            'daftar' => $daftar,
            'penjamins' => Penjamin::orderBy('nama')->get(['id', 'nama']),
        ]);
    }

    /**
     * Simpan margin farmasi pada kunci unik penjamin.
     */
    public function farmasiStore(Request $request)
    {
        Gate::authorize('master_data.medis');

        $data = $request->validate([
            'penjamin_id' => ['required', 'exists:penjamins,id'],
            'margin_percent' => ['required', 'numeric', 'min:0'],
            'nomor_sk' => ['nullable', 'string', 'max:100'],
            'tanggal_sk' => ['nullable', 'date'],
        ]);

        TarifFarmasiKelas::updateOrCreate(
            ['penjamin_id' => $data['penjamin_id']],
            [
                'margin_percent' => $data['margin_percent'],
                'nomor_sk' => $data['nomor_sk'] ?? null,
                'tanggal_sk' => $data['tanggal_sk'] ?? null,
            ],
        );

        return redirect()->back()->with('success', 'Margin farmasi disimpan.');
    }

    /**
     * Hapus margin farmasi.
     */
    public function farmasiDestroy(TarifFarmasiKelas $tarif)
    {
        Gate::authorize('master_data.medis');

        $tarif->delete();

        return redirect()->back()->with('success', 'Margin farmasi dihapus.');
    }
}
