<?php

namespace App\Http\Controllers\Module\PelayananPenunjang;

use App\Enums\StatusOrderLab;
use App\Exceptions\HasilLaboratoriFinalException;
use App\Http\Controllers\Controller;
use App\Models\Lab\LabHasil;
use App\Models\Lab\LabOrder;
use App\Models\Lab\LabOrderItem;
use App\Models\Lab\LabParameter;
use App\Models\Master\GroupLab\GroupLab;
use App\Models\Module\Pemdaftaran\Pendaftaran;
use App\Models\Module\SDM\Dokter;
use App\Services\Lab\LayananOrderLab;
use App\Services\Lab\PenyimpanHasilLab;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class Laboratorium_Controller extends Controller
{
    public function __construct(
        private readonly LayananOrderLab $order,
        private readonly PenyimpanHasilLab $hasil,
    ) {}

    /**
     * Daftar order laboratorium.
     */
    public function index(Request $request)
    {
        Gate::authorize('lab.hasil_view');

        $orders = LabOrder::with(['pasien:id,nama,no_rm', 'pendaftaran:id,nomor_register'])
            ->when($request->string('status')->isNotEmpty(), function ($query) use ($request): void {
                $query->where('status', $request->string('status')->toString());
            })
            ->when($request->string('cari')->isNotEmpty(), function ($query) use ($request): void {
                $cari = $request->string('cari')->toString();
                $query->whereHas('pasien', function ($pasien) use ($cari): void {
                    $pasien->where('nama', 'like', "%{$cari}%")
                        ->orWhere('no_rm', 'like', "%{$cari}%");
                });
            })
            ->latest('tanggal')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('module/pelayanan-penunjang/laboratorium/index', [
            'orders' => $orders,
            'filters' => [
                'status' => $request->string('status')->toString(),
                'cari' => $request->string('cari')->toString(),
            ],
        ]);
    }

    /**
     * Formulir order baru.
     */
    public function create(Request $request)
    {
        Gate::authorize('lab.order');

        return Inertia::render('module/pelayanan-penunjang/laboratorium/create', [
            'pendaftarans' => Pendaftaran::query()
                ->with('pasien')
                ->latest('tanggal_kujungan')
                ->limit(50)
                ->get(['id', 'pasien_id', 'nomor_register', 'tanggal_kujungan']),
            'parameters' => LabParameter::where('aktif', true)
                ->orderBy('urutan')
                ->get(['id', 'kode', 'nama', 'satuan', 'numerik']),
            // Group laboratorium (master): paket parameter CBC/kimia dsb. untuk
            // pemilihan cerdas di form order — klik sekali memilih seluruh
            // parameter di dalamnya.
            'group_lab' => GroupLab::query()
                ->with(['items' => function ($q) {
                    $q->orderBy('urutan')->with('parameter:id,kode,nama,satuan');
                }])
                ->orderBy('nama')
                ->get(['id', 'nama']),
        ]);
    }

    /**
     * Simpan order baru.
     */
    public function store(Request $request)
    {
        Gate::authorize('lab.order');

        $data = $request->validate([
            'pendaftaran_id' => ['required', 'integer', 'exists:pendaftarans,id'],
            'cito' => ['nullable', 'boolean'],
            'icd10' => ['nullable', 'string', 'max:20'],
            'catatan' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.nama' => ['required', 'string', 'max:150'],
            'items.*.bidang' => ['nullable', 'string', 'max:150'],
            'items.*.sub_bidang' => ['nullable', 'string', 'max:150'],
            'items.*.parameter_ids' => ['nullable', 'array'],
            'items.*.parameter_ids.*' => ['integer', 'exists:lab_parameters,id'],
        ]);

        $pendaftaran = Pendaftaran::findOrFail($data['pendaftaran_id']);

        $order = $this->order->buat(
            $pendaftaran,
            [
                'items' => $data['items'],
                'cito' => (bool) ($data['cito'] ?? false),
                'icd10' => $data['icd10'] ?? null,
                'catatan' => $data['catatan'] ?? null,
            ],
            Dokter::where('users', $request->user()->id)->first(),
            $request->user()->id,
        );

        return redirect()
            ->route('pelayanan-penunjang.laboratorium.show', $order)
            ->with('success', "Order laboratorium {$order->nomor} berhasil disimpan.");
    }

    /**
     * Detail order beserta hasil.
     */
    public function show(Request $request, LabOrder $laboratorium)
    {
        Gate::authorize('lab.hasil_view');

        $order = $laboratorium->load([
            'pasien:id,nama,no_rm,tanggal_lahir,jenis_kelamin',
            'pendaftaran:id,nomor_register,tanggal_kujungan',
            'items.hasil.parameter:id,kode,nama,satuan,numerik',
        ]);

        // Parameter yang diminta pada tiap item diambil dari `parameter_ids`.
        // Tanpa ini halaman detail tidak tahu parameter mana yang masih perlu
        // diisi, sehingga petugas tidak dapat memasukkan hasil baru.
        $parameterDiminta = LabParameter::query()
            ->whereIn('id', $order->items->pluck('parameter_ids')->flatten()->filter()->unique())
            ->get(['id', 'kode', 'nama', 'satuan', 'numerik'])
            ->keyBy('id');

        $order->setAttribute(
            'parameter_diminta',
            $order->items->mapWithKeys(fn (LabOrderItem $item): array => [
                $item->id => $parameterDiminta->only($item->parameter_ids ?? [])->values(),
            ]),
        );

        return Inertia::render('module/pelayanan-penunjang/laboratorium/show', [
            'order' => $order,
            'canInput' => $request->user()->can('lab.hasil_create'),
            'canFinal' => $request->user()->can('lab.hasil_final'),
        ]);
    }

    /**
     * Simpan hasil untuk satu parameter.
     */
    public function simpanHasil(Request $request, LabOrder $laboratorium, LabOrderItem $item)
    {
        Gate::authorize('lab.hasil_create');

        $data = $request->validate([
            'lab_parameter_id' => ['required', 'integer', 'exists:lab_parameters,id'],
            'nilai' => ['nullable', 'string', 'max:250'],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ]);

        // Pastikan item benar-benar milik order pada URL. Tanpa pemeriksaan ini
        // hasil bisa ditulis ke order lain hanya dengan menebak id item.
        if ((int) $item->lab_order_id !== (int) $laboratorium->id) {
            abort(404);
        }

        $parameter = LabParameter::findOrFail($data['lab_parameter_id']);

        try {
            $hasil = $this->hasil->simpan(
                $item,
                $parameter,
                $data['nilai'] ?? null,
                catatan: $data['catatan'] ?? null,
                dimasukanOleh: $request->user()->id,
            );
        } catch (HasilLaboratoriFinalException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with(
            'success',
            $hasil->bendera->kritis()
                ? "Nilai kritis terdeteksi ({$hasil->bendera->label()}). Segera verifikasi."
                : 'Hasil laboratorium tersimpan.',
        );
    }

    /**
     * Finalkan hasil.
     */
    public function finalkan(Request $request, LabOrder $laboratorium, LabHasil $hasil)
    {
        Gate::authorize('lab.hasil_final');

        if ((int) $hasil->lab_order_id !== (int) $laboratorium->id) {
            abort(404);
        }

        $this->hasil->finalkan($hasil, $request->user()->id);

        return back()->with('success', 'Hasil laboratorium difinalkan.');
    }

    /**
     * Ubah status order.
     */
    public function ubahStatus(Request $request, LabOrder $laboratorium)
    {
        Gate::authorize('lab.order');

        $data = $request->validate([
            'status' => ['required', 'string'],
        ]);

        $tujuan = StatusOrderLab::tryFrom($data['status']);

        if ($tujuan === null) {
            return back()->with('error', 'Status tidak dikenal.');
        }

        $this->order->ubahStatus($laboratorium, $tujuan);

        return back()->with('success', "Status order diubah ke {$tujuan->label()}.");
    }

    /**
     * Master parameter beserta rentang rujukan.
     */
    public function parameter()
    {
        Gate::authorize('lab.parameter_view');

        return Inertia::render('module/pelayanan-penunjang/laboratorium/parameter', [
            'parameters' => LabParameter::with('rentangs')->orderBy('urutan')->get(),
        ]);
    }
}
