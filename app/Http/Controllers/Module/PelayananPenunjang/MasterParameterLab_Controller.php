<?php

namespace App\Http\Controllers\Module\PelayananPenunjang;

use App\Http\Controllers\Controller;
use App\Http\Requests\Lab\SimpanParameterLabRequest;
use App\Http\Requests\Lab\SimpanRentangRujukanRequest;
use App\Models\Lab\LabParameter;
use App\Models\Lab\LabRentangRujukan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Pengelolaan master parameter laboratorium beserta rentang rujukannya.
 *
 * Nilai rujukan klinis tidak boleh dikarang oleh sistem. Halaman ini hanya
 * menyediakan tempat untuk memasukkan angka dari pedoman laboratorium masing-
 * masing instalasi, beserta sumbernya pada kolom catatan.
 */
class MasterParameterLab_Controller extends Controller
{
    /**
     * Daftar parameter beserta rentang rujukannya.
     */
    public function index(Request $request)
    {
        Gate::authorize('lab.parameter_view');

        $parameters = LabParameter::query()
            ->with(['rentangs' => fn ($query) => $query->orderBy('id')])
            ->when($request->string('cari')->isNotEmpty(), function ($query) use ($request): void {
                $cari = $request->string('cari')->toString();

                $query->where(function ($inner) use ($cari): void {
                    $inner->where('nama', 'like', "%{$cari}%")
                        ->orWhere('kode', 'like', "%{$cari}%")
                        ->orWhere('loinc', 'like', "%{$cari}%");
                });
            })
            ->orderBy('urutan')
            ->orderBy('nama')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('module/pelayanan-penunjang/laboratorium/master/index', [
            'parameters' => $parameters,
            'filters' => ['cari' => $request->string('cari')->toString()],
            'canManage' => $request->user()->can('lab.parameter_manage'),
            'dapatVerifikasi' => $request->user()->can('lab.rentang_verify'),
        ]);
    }

    /**
     * Simpan parameter baru.
     */
    public function store(SimpanParameterLabRequest $request)
    {
        LabParameter::create($request->validated());

        return back()->with('success', 'Parameter laboratorium berhasil ditambahkan.');
    }

    /**
     * Ubah parameter yang sudah ada.
     */
    public function update(SimpanParameterLabRequest $request, LabParameter $parameter)
    {
        $parameter->update($request->validated());

        return back()->with('success', 'Parameter laboratorium berhasil diperbarui.');
    }

    /**
     * Nonaktifkan parameter.
     *
     * Parameter tidak dihapus fisik karena hasil laboratorium lama merujuk
     * padanya. Menghapus akan membuat rekam medis lama tidak dapat dibaca.
     */
    public function destroy(LabParameter $parameter)
    {
        Gate::authorize('lab.parameter_manage');

        if ($parameter->rentangs()->exists()) {
            $parameter->update(['aktif' => false]);

            return back()->with(
                'success',
                'Parameter dinonaktifkan karena masih memiliki rentang rujukan.'
            );
        }

        if ($parameter->hasil()->exists()) {
            $parameter->update(['aktif' => false]);

            return back()->with(
                'success',
                'Parameter dinonaktifkan karena sudah memiliki hasil laboratorium.'
            );
        }

        $parameter->delete();

        return back()->with('success', 'Parameter laboratorium berhasil dihapus.');
    }

    /**
     * Simpan rentang rujukan untuk satu parameter.
     */
    public function simpanRentang(SimpanRentangRujukanRequest $request)
    {
        $data = $request->validated();

        LabRentangRujukan::create($data);

        return back()->with('success', 'Rentang rujukan berhasil disimpan.');
    }

    /**
     * Ubah rentang rujukan.
     */
    public function ubahRentang(SimpanRentangRujukanRequest $request, LabRentangRujukan $rentang)
    {
        $data = $request->validated();
        $data['lab_parameter_id'] = $rentang->lab_parameter_id;

        $rentang->update($data);

        return back()->with('success', 'Rentang rujukan berhasil diperbarui.');
    }

    /**
     * Hapus rentang rujukan.
     */
    public function hapusRentang(LabRentangRujukan $rentang)
    {
        Gate::authorize('lab.parameter_manage');

        $terpakai = DB::table('lab_hasils')
            ->where('lab_parameter_id', $rentang->lab_parameter_id)
            ->whereNotNull('tanggal_hasil')
            ->exists();

        if ($terpakai) {
            $rentang->update(['aktif' => false]);

            return back()->with(
                'success',
                'Rentang dinonaktifkan karena sudah dipakai menilai hasil.'
            );
        }

        $rentang->delete();

        return back()->with('success', 'Rentang rujukan berhasil dihapus.');
    }

    /**
     * Tandai rentang sudah ditelaah kepala laboratorium.
     *
     * Izin dipisah dari `parameter_manage` karena memvalidasi angka klinis
     * berbeda tingkat risikonya dengan sekadar menambah data master. Tanpa
     * penanda ini rentang tidak boleh dipakai menilai hasil.
     */
    public function verifikasiRentang(Request $request, LabRentangRujukan $rentang)
    {
        Gate::authorize('lab.rentang_verify');

        $rentang->update([
            'terverifikasi' => true,
            'terverifikasi_oleh' => $request->user()->id,
            'terverifikasi_pada' => now(),
        ]);

        return back()->with('success', 'Rentang rujukan ditandai terverifikasi dan kini dipakai menilai hasil.');
    }

    /**
     * Cabut penanda verifikasi, misalnya karena metode alat berubah.
     */
    public function cabutVerifikasiRentang(LabRentangRujukan $rentang)
    {
        Gate::authorize('lab.rentang_verify');

        $rentang->update([
            'terverifikasi' => false,
            'terverifikasi_oleh' => null,
            'terverifikasi_pada' => null,
        ]);

        return back()->with('success', 'Penanda verifikasi dicabut. Rentang tidak lagi dipakai menilai hasil.');
    }
}
