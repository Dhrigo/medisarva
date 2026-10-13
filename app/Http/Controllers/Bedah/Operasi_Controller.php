<?php

namespace App\Http\Controllers\Bedah;

use App\Enums\Bedah\StatusOperasi;
use App\Exceptions\OperasiException;
use App\Http\Controllers\Controller;
use App\Models\Bedah\Operasi;
use App\Models\Module\Pemdaftaran\Pendaftaran;
use App\Models\Module\SDM\Dokter;
use App\Services\Bedah\LayananOperasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Operasi bedah.
 *
 * Meniru SIMGOS dengan perbaikan analisis: durasi dihitung server, state machine,
 * implan harus nomor seri, dan laporan operasi wajib diisi.
 */
class Operasi_Controller extends Controller
{
    public function __construct(
        private readonly LayananOperasi $layanan,
    ) {}

    public function index(Request $request)
    {
        Gate::authorize('bedah.view');

        $operasian = Operasi::query()
            ->with('pasien:id,nama,no_rm')
            ->when($request->string('status')->isNotEmpty(), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('module/bedah/operasi/index', [
            'operasian' => $operasian,
            'filters' => ['status' => $request->string('status')->toString()],
        ]);
    }

    public function create()
    {
        Gate::authorize('bedah.operasi_create');

        return Inertia::render('module/bedah/operasi/create', [
            'pendaftarans' => Pendaftaran::query()
                ->with('pasien:id,nama,no_rm')
                ->where('final_hasil', true)
                ->latest('id')
                ->limit(50)
                ->get(['id', 'pasien_id', 'nomor_register']),
            'dokters' => Dokter::query()
                ->orderBy('nama')
                ->limit(100)
                ->get(['id', 'nama', 'kode']),
        ]);
    }

    public function store(Request $request)
    {
        Gate::authorize('bedah.operasi_create');

        $data = $request->validate([
            'pendaftaran_id' => ['required', 'integer', 'exists:pendaftarans,id'],
            'pasien_id' => ['required', 'integer', 'exists:pasiens,id'],
            'operator' => ['nullable', 'integer'],
            'asisten_operator' => ['nullable', 'integer'],
            'operator_anastesi' => ['nullable', 'integer'],
            'jenis_operasi' => ['nullable', 'string', 'max:50'],
            'golongan_operasi' => ['nullable', 'in:elective,emergency,cito'],
            'nama_operasi' => ['required', 'string', 'max:200'],
            'tanggal_mulai' => ['required', 'date'],
            'laporan_operasi' => ['nullable', 'string', 'max:5000'],
            'menggunakan_implan' => ['boolean'],
            'jenis_implan' => ['nullable', 'string', 'max:100', 'required_if:menggunakan_implan,1'],
            'nama_implan' => ['nullable', 'string', 'max:191', 'required_if:menggunakan_implan,1'],
            'no_seri_implan' => ['nullable', 'string', 'max:100', 'required_if:menggunakan_implan,1'],
        ]);

        $data['status'] = StatusOperasi::Dijadwalkan->value;
        $operasi = Operasi::create($data);

        return redirect()
            ->route('bedah.operasi.show', $operasi)
            ->with('success', "Operasi #{$operasi->id} dijadwalkan.");
    }

    public function show(Operasi $operasi)
    {
        Gate::authorize('bedah.operasi_update');

        $operasi->load('pasien:id,nama,no_rm,jenis_kelamin,tanggal_lahir');

        return Inertia::render('module/bedah/operasi/show', [
            'operasi' => $operasi,
            'permissions' => [
                'mulai' => request()->user()->can('bedah.operasi_update'),
                'mulaiSelesai' => request()->user()->can('bedah.laporan_operasi'),
            ],
        ]);
    }

    public function mulai(Request $request, Operasi $operasi)
    {
        try {
            $this->layanan->mulai($operasi);
        } catch (OperasiException $galat) {
            return back()->with('error', $galat->getMessage());
        }

        return back()->with('success', 'Operasi dimulai.');
    }

    public function selesaikan(Request $request, Operasi $operasi)
    {
        Gate::authorize('bedah.laporan_operasi');

        $data = $request->validate([
            'waktu_selesai' => ['required', 'date'],
            'laporan_operasi' => ['required', 'string', 'max:5000'],
            'komplikasi' => ['nullable', 'string', 'max:2000'],
            'menggunakan_implan' => ['boolean'],
            'jenis_implan' => ['nullable', 'string', 'max:100', 'required_if:menggunakan_implan,1'],
            'nama_implan' => ['nullable', 'string', 'max:191', 'required_if:menggunakan_implan,1'],
            'no_seri_implan' => ['nullable', 'string', 'max:100', 'required_if:menggunakan_implan,1'],
        ]);

        try {
            $operasi->update([
                'laporan_operasi' => $data['laporan_operasi'],
                'komplikasi' => $data['komplikasi'] ?? null,
                'menggunakan_implan' => (bool) ($data['menggunakan_implan'] ?? false),
                'jenis_implan' => $data['jenis_implan'] ?? null,
                'nama_implan' => $data['nama_implan'] ?? null,
                'no_seri_implan' => $data['no_seri_implan'] ?? null,
            ]);

            $this->layanan->selesaikan($operasi->fresh(), $data['waktu_selesai']);
        } catch (OperasiException $galat) {
            return back()->with('error', $galat->getMessage());
        }

        return back()->with('success', 'Operasi diselesaikan. Durasi dihitung sistem.');
    }

    public function batalkan(Request $request, Operasi $operasi)
    {
        try {
            $this->layanan->batalkan($operasi, $request->input('alasan', ''));
        } catch (OperasiException $galat) {
            return back()->with('error', $galat->getMessage());
        }

        return back()->with('success', 'Operasi dibatalkan.');
    }
}
