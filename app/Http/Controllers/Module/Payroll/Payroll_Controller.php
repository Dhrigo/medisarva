<?php

namespace App\Http\Controllers\Module\Payroll;

use App\Http\Controllers\Controller;
use App\Models\Module\Payroll\Absensi;
use App\Models\Module\Payroll\Cuti;
use App\Models\Module\Payroll\JabatanSdm;
use App\Models\Module\Payroll\PegajianGaji;
use App\Models\Module\Payroll\Periode;
use App\Models\User;
use App\Services\Payroll\KalkulatorPph21;
use App\Services\Payroll\LayananPayroll;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use RuntimeException;

class Payroll_Controller extends Controller
{
    public function __construct(
        private readonly LayananPayroll $layanan,
    ) {}

    /**
     * Halaman payroll: daftar pegajian gaji beserta periode dan jabatan.
     */
    public function index()
    {
        Gate::authorize('sdm.view');

        return Inertia::render('module/payroll/index', [
            'daftar' => PegajianGaji::query()
                ->with('user:id,name', 'periode:id,periode', 'jabatan:id,nama')
                ->latest('id')
                ->paginate(25),
            'periodes' => Periode::query()->orderByDesc('periode')->get(['id', 'periode']),
            'jabatans' => JabatanSdm::query()->orderBy('nama')->get(['id', 'nama']),
            'pegawais' => User::query()->orderBy('name')->get(['id', 'name']),
            'absensiHariIni' => Absensi::query()
                ->where('user_id', auth()->id())
                ->where('tanggal', today())
                ->first(['id', 'jam_masuk', 'jam_keluar', 'status']),
            'cutis' => Cuti::query()
                ->with('user:id,name')
                ->latest('id')
                ->limit(25)
                ->get(['id', 'user_id', 'mulai', 'selesai', 'jenis', 'status']),
        ]);
    }

    /**
     * Simpan (atau perbarui) pegajian gaji satu pegawai pada satu periode.
     */
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('sdm.payroll');

        $data = $request->validate([
            'periode_id' => ['required', 'exists:payroll_periodes,id'],
            'user_id' => ['required', 'exists:users,id'],
            'jumlah' => ['required', 'numeric', 'min:0'],
            'tunjangan' => ['nullable', 'numeric', 'min:0'],
            'potongan' => ['nullable', 'numeric', 'min:0'],
            'jabatan_id' => ['nullable', 'exists:jabatan_sdms,id'],
            'status_ptkp' => ['nullable', 'string', 'in:'.implode(',', KalkulatorPph21::statusValid())],
            'npwp' => ['nullable', 'boolean'],
            'iuran_pensiun' => ['nullable', 'numeric', 'min:0'],
            'metode_pph' => ['nullable', 'string', 'in:ter,progresif'],
        ]);

        $this->layanan->hitungPegajian(
            periode: Periode::query()->findOrFail($data['periode_id']),
            user: User::query()->findOrFail($data['user_id']),
            jumlah: (float) $data['jumlah'],
            tunjangan: (float) ($data['tunjangan'] ?? 0),
            potongan: (float) ($data['potongan'] ?? 0),
            jabatanId: $data['jabatan_id'] ?? null,
            statusPtkp: $data['status_ptkp'] ?? 'TK/0',
            npwp: (bool) ($data['npwp'] ?? true),
            iuranPensiun: (float) ($data['iuran_pensiun'] ?? 0),
            metodePph: $data['metode_pph'] ?? 'ter',
        );

        return redirect()->back();
    }

    /**
     * Rekonsiliasi PPh 21 setahun satu pegawai; hasilnya disampaikan lewat
     * pesan sukses agar terbaca pada kartu notifikasi halaman payroll.
     */
    public function rekonsiliasi(Request $request): RedirectResponse
    {
        Gate::authorize('sdm.payroll');

        $data = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'tahun' => ['required', 'integer', 'min:2000', 'max:2100'],
        ]);

        try {
            $hasil = $this->layanan->rekonsiliasi(
                User::query()->findOrFail($data['user_id']),
                (int) $data['tahun'],
            );
        } catch (RuntimeException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        $rupiah = static fn (float $angka): string => number_format($angka, 0, ',', '.');

        return redirect()->back()->with(
            'success',
            "Rekonsiliasi {$data['tahun']} ({$hasil['bulan']} bulan): PPh setahun Rp{$rupiah($hasil['pph21_setahun'])}, "
            ."sudah dipotong Rp{$rupiah($hasil['sudah_dipotong'])}, selisih Rp{$rupiah($hasil['selisih'])}."
        );
    }

    /**
     * Tutup periode payroll agar data gajinya terkunci.
     */
    public function tutup(Request $request, Periode $periode): RedirectResponse
    {
        Gate::authorize('sdm.payroll');

        $this->layanan->tutup($periode);

        return redirect()->back();
    }

    /**
     * Catat absensi masuk atau keluar untuk pengguna yang sedang masuk.
     */
    public function absensi(Request $request): RedirectResponse
    {
        Gate::authorize('sdm.payroll');

        $data = $request->validate([
            'jenis' => ['required', 'in:masuk,keluar'],
            'waktu' => ['nullable', 'date_format:H:i:s,H:i'],
        ]);

        $this->layanan->absen($request->user(), $data['jenis'], $data['waktu'] ?? null);

        return redirect()->back();
    }

    /**
     * Ajukan cuti pegawai; cuti baru selalu berstatus menunggu.
     */
    public function cutiStore(Request $request): RedirectResponse
    {
        Gate::authorize('sdm.payroll');

        $data = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'mulai' => ['required', 'date'],
            'selesai' => ['required', 'date', 'after:mulai'],
            'jenis' => ['required', 'string', 'max:60'],
            'catatan' => ['nullable', 'string'],
        ]);

        Cuti::create($data);

        return redirect()->back();
    }

    /**
     * Setujui atau tolak pengajuan cuti yang masih menunggu.
     */
    public function cutiVerifikasi(Request $request, Cuti $cuti): RedirectResponse
    {
        Gate::authorize('sdm.payroll');

        $data = $request->validate([
            'status' => ['required', 'in:disetujui,ditolak'],
        ]);

        try {
            $this->layanan->verifikasiCuti($cuti, $data['status']);
        } catch (RuntimeException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('success', "Cuti {$data['status']}.");
    }
}
