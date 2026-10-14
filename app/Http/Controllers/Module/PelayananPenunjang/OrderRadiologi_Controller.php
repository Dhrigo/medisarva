<?php

namespace App\Http\Controllers\Module\PelayananPenunjang;

use App\Enums\Radiologi\StatusOrderRadiologi;
use App\Exceptions\OrderRadiologiException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Radiologi\BacaOrderRadiologiRequest;
use App\Http\Requests\Radiologi\SimpanOrderRadiologiRequest;
use App\Models\Module\Pemdaftaran\Pendaftaran;
use App\Models\Module\SDM\Dokter;
use App\Models\Radiologi\RadiologiOrder;
use App\Services\Radiologi\LayananRadiologi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Order dan hasil radiologi.
 *
 * Order ditulis bebas; verifikasi yang menegakkan status kehamilan dan
 * target baca. Bacaan ditulis radiolog, bukan dihitung sistem, sehingga tidak
 * ada flag abnormal otomatis seperti pada laboratorium.
 */
class OrderRadiologi_Controller extends Controller
{
    public function __construct(
        private readonly LayananRadiologi $layanan,
    ) {}

    /**
     * Daftar order radiologi.
     */
    public function index(Request $request)
    {
        Gate::authorize('radiologi.hasil_view');

        $orders = RadiologiOrder::query()
            ->with(['pasien:id,nama,no_rm', 'items:id,radiologi_order_id,nama_pemeriksaan'])
            ->when($request->string('status')->isNotEmpty(), function ($query) use ($request): void {
                $query->where('status', $request->string('status')->toString());
            })
            ->when($request->string('prioritas')->isNotEmpty(), function ($query) use ($request): void {
                $query->where('prioritas', $request->string('prioritas')->toString());
            })
            ->when($request->integer('episode_id') > 0, function ($query) use ($request): void {
                $query->where('episode_type', 'pendaftaran')
                    ->where('episode_id', $request->integer('episode_id'));
            })
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('module/pelayanan-penunjang/radiologi/index', [
            'orders' => $orders,
            'filters' => [
                'status' => $request->string('status')->toString(),
                'prioritas' => $request->string('prioritas')->toString(),
                'episode_id' => $request->integer('episode_id'),
            ],
            'antreanTerlambat' => RadiologiOrder::terlambat()->count(),
        ]);
    }

    /**
     * Formulir order baru.
     */
    public function create()
    {
        Gate::authorize('radiologi.order');

        return Inertia::render('module/pelayanan-penunjang/radiologi/create', [
            // Picker pendaftaran: pasien & dokter terisi otomatis.
            'pendaftarans' => Pendaftaran::query()
                ->with([
                    'pasien:id,nama,no_rm',
                    'dokter:id,nama',
                ])
                ->latest('id')
                ->limit(200)
                ->get(['id', 'nomor_register', 'tanggal_kujungan', 'pasien_id', 'dokter_id']),
            'dokters' => Dokter::query()
                ->orderBy('nama')
                ->limit(200)
                ->get(['id', 'nama']),
        ]);
    }

    /**
     * Simpan order sebagai draf.
     */
    public function store(SimpanOrderRadiologiRequest $request)
    {
        $order = DB::transaction(function () use ($request): RadiologiOrder {
            $order = RadiologiOrder::create([
                'episode_type' => 'pendaftaran',
                'episode_id' => $request->integer('pendaftaran_id'),
                'pendaftaran_id' => $request->integer('pendaftaran_id'),
                'pasien_id' => $request->integer('pasien_id'),
                'dokter_id' => $request->input('dokter_id'),
                'modality' => $request->input('modality'),
                'prioritas' => $request->string('prioritas')->toString(),
                'tanggal' => $request->date('tanggal'),
                'hamil' => $request->boolean('hamil'),
                'berat_badan_kg' => $request->input('berat_badan_kg'),
                'catatan' => $request->input('catatan'),
                'status' => StatusOrderRadiologi::Draf,
                'dibuat_oleh' => $request->user()->id,
            ]);

            foreach ($request->validated()['items'] as $item) {
                $order->items()->create([
                    'nama_pemeriksaan' => $item['nama_pemeriksaan'],
                    'pemeriksaan_id' => $item['pemeriksaan_id'] ?? null,
                    'jenis_id' => $item['jenis_id'] ?? null,
                    'ruang_id' => $item['ruang_id'] ?? null,
                ]);
            }

            return $order;
        });

        return redirect()
            ->route('pelayanan-penunjang.radiologi.show', $order)
            ->with('success', "Order radiologi #{$order->id} disimpan sebagai draf.");
    }

    /**
     * Detail order beserta hasil bila sudah dibaca.
     */
    public function show(RadiologiOrder $radiologi)
    {
        Gate::authorize('radiologi.hasil_view');

        $radiologi->load([
            'pasien:id,nama,no_rm,tanggal_lahir,jenis_kelamin',
            'items',
            'hasils',
            'dokter:id,nama',
        ]);

        return Inertia::render('module/pelayanan-penunjang/radiologi/show', [
            'order' => $radiologi,
            'permissions' => [
                'verifikasi' => request()->user()->can('radiologi.verifikasi'),
                'baca' => request()->user()->can('radiologi.baca'),
                'batal' => request()->user()->can('radiologi.order_batal'),
            ],
        ]);
    }

    /**
     * Verifikasi order: periksa status kehamilan dan tetapkan target baca.
     */
    public function verifikasi(Request $request, RadiologiOrder $radiologi)
    {
        Gate::authorize('radiologi.verifikasi');

        try {
            $this->layanan->verifikasi($radiologi);
        } catch (OrderRadiologiException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Order diverifikasi dan masuk antrean baca.');
    }

    /**
     * Simpan bacaan radiolog.
     */
    public function baca(BacaOrderRadiologiRequest $request, RadiologiOrder $radiologi)
    {
        try {
            $this->layanan->baca(
                $radiologi,
                $request->string('temuan')->toString(),
                $request->string('kesan')->toString(),
                $request->boolean('abnormal'),
                $request->user()->id,
                $request->input('study_instance_uid'),
            );
        } catch (OrderRadiologiException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Hasil radiologi tersimpan dan order ditutup.');
    }

    /**
     * Batalkan order yang belum selesai dibaca.
     */
    public function batalkan(Request $request, RadiologiOrder $radiologi)
    {
        Gate::authorize('radiologi.order_batal');

        $data = $request->validate([
            'catatan' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'catatan.required' => 'Keterangan pembatalan wajib diisi.',
            'catatan.min' => 'Keterangan pembatalan minimal 5 karakter.',
        ]);

        try {
            $this->layanan->batalkan($radiologi, $data['catatan']);
        } catch (OrderRadiologiException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Order radiologi dibatalkan.');
    }
}
