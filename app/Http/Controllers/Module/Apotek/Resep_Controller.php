<?php

namespace App\Http\Controllers\Module\Apotek;

use App\Enums\Apotek\StatusResep;
use App\Exceptions\PelanggaranKeselamatanException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Apotek\SimpanResepRequest;
use App\Http\Requests\Apotek\VerifikasiResepRequest;
use App\Models\Apotek\Resep;
use App\Models\Master\Resep\FrekuensiAturanResep;
use App\Models\Module\Pemdaftaran\Pendaftaran;
use App\Models\Module\SDM\Dokter;
use App\Services\Apotek\PembatalResep;
use App\Services\Apotek\PencatatBypass;
use App\Services\Apotek\VerifikatorResep;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Resep pada domain apotek yang memakai gerbang keselamatan.
 *
 * Penulisan resep bebas; yang menentukan boleh tidaknya obat keluar adalah
 * verifikasi. Pemisahan itu bukan pilihan antarmuka melainkan tiruan pola dua
 * tingkat SIMGOS: peringatan saat prescribing, blok keras saat episode ditutup.
 */
class Resep_Controller extends Controller
{
    public function __construct(
        private readonly VerifikatorResep $verifikator,
        private readonly PencatatBypass $pencatat,
        private readonly PembatalResep $pembatal,
    ) {}

    /**
     * Daftar resep.
     */
    public function index(Request $request)
    {
        Gate::authorize('apotek.view');

        $reseps = Resep::query()
            ->with(['pasien:id,nama,no_rm', 'items:id,apotek_resep_id'])
            ->when($request->string('status')->isNotEmpty(), function ($query) use ($request): void {
                $query->where('status', $request->string('status')->toString());
            })
            ->when($request->string('episode_ref')->isNotEmpty(), function ($query) use ($request): void {
                $query->where('episode_type', 'pendaftaran')
                    ->where('episode_id', $request->integer('episode_id'));
            })
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('module/apotek/resep/index', [
            'reseps' => $reseps,
            'filters' => [
                'status' => $request->string('status')->toString(),
                'episode_id' => $request->integer('episode_id'),
            ],
        ]);
    }

    /**
     * Formulir resep baru.
     */
    public function create()
    {
        Gate::authorize('apotek.resep_create');

        return Inertia::render('module/apotek/resep/create', [
            // Frekuensi aturan resep (master baru) untuk dropdown signa.
            'frekuensi_resep' => FrekuensiAturanResep::query()
                ->with('kategori')
                ->orderBy('nama')
                ->get(['id', 'nama', 'tipe', 'interval_jam', 'kategori_id']),
            // Pendaftaran + dokter untuk picker: pilih pendaftaran, pasien dan
            // dokter terisi otomatis (tak perlu ketik ID mentah).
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
     * Simpan resep sebagai draf.
     *
     * Peringatan keselamatan ikut dikembalikan tetapi tidak memblokir, sesuai
     * SIMGOS yang mengembalikan SUCCESS bernilai true sambil menyertakan
     * informasi formularium.
     */
    public function store(SimpanResepRequest $request)
    {
        $resep = DB::transaction(function () use ($request): Resep {
            $resep = Resep::create([
                'episode_type' => 'pendaftaran',
                'episode_id' => $request->integer('pendaftaran_id'),
                'pendaftaran_id' => $request->integer('pendaftaran_id'),
                'pasien_id' => $request->integer('pasien_id'),
                'dokter_id' => $request->input('dokter_id'),
                'tanggal' => $request->date('tanggal'),
                'formularium' => $request->integer('formularium'),
                'status' => StatusResep::Draf,
                'dibuat_oleh' => $request->user()->id,
            ]);

            foreach ($request->validated()['items'] as $item) {
                $resep->items()->create([
                    'kode_barang' => $item['kode_barang'],
                    'nama_barang' => $item['nama_barang'],
                    'qty' => $item['qty'],
                    'satuan' => $item['satuan'] ?? null,
                    'ruang_id' => $item['ruang_id'] ?? null,
                    'asal_resep' => $item['asal_resep'] ?? null,
                    'sisa_layanan_qty' => $item['sisa_layanan_qty'] ?? null,
                    'instruksi' => $item['instruksi'] ?? null,
                    'signa' => $item['signa'] ?? null,
                ]);
            }

            return $resep;
        });

        $peringatan = $this->verifikator->peringatan($resep->fresh());

        return redirect()
            ->route('apotek.resep.show', $resep)
            ->with('success', "Resep {$resep->id} disimpan sebagai draf.")
            ->with('peringatan', $peringatan);
    }

    /**
     * Detail resep beserta hasil pemeriksaan gerbang.
     */
    public function show(Resep $resep)
    {
        Gate::authorize('apotek.view');

        $resep->load(['pasien:id,nama,no_rm,tanggal_lahir,jenis_kelamin', 'items', 'dokter:id,nama']);

        $hasil = $this->verifikator->periksa($resep);
        $audit = $this->pencatat->riwayat($resep->episodeRef());

        return Inertia::render('module/apotek/resep/show', [
            'resep' => $resep,
            'temuan' => array_map(
                fn ($temuan): array => $temuan->keArray(),
                $hasil->temuan,
            ),
            'auditBypass' => array_map(
                fn ($baris): array => [
                    'jenis' => $baris->jenis_pelanggaran,
                    'kode_barang' => $baris->kode_barang,
                    'nama_barang' => $baris->nama_barang,
                    'alasan' => $baris->alasan,
                    'petugas' => $baris->petugas?->name,
                    'pada' => $baris->disetujui_pada?->toDateTimeString(),
                ],
                $audit,
            ),
            'permissions' => [
                'verify' => request()->user()->can('apotek.resep_verify'),
                'bypass' => request()->user()->can('apotek.resep_bypass'),
                'batal' => request()->user()->can('apotek.resep_batal'),
            ],
            'sudahMempotongStok' => $this->pembatal->sudahMempotongStok($resep),
        ]);
    }

    /**
     * Verifikasi resep.
     *
     * Temuan yang tidak boleh dilewati membuat verifikasi gagal dan resep
     * tetap draf. Melewati temuan yang memang boleh memerlukan alasan dan
     * terpisah tercatat sebagai audit.
     */
    public function verifikasi(VerifikasiResepRequest $request, Resep $resep)
    {
        $bypass = $request->input('temuan_bypass', []);

        // Izin dilewati dicek terpisah dari verifikasi agar petugas yang
        // berwenang memverifikasi tidak otomatis boleh melewati aturan.
        if ($bypass !== [] && ! $request->user()->can('apotek.resep_bypass')) {
            return back()->with(
                'error',
                'Anda tidak berwenang melewati aturan keselamatan obat.',
            );
        }

        try {
            $this->verifikator->verifikasi(
                $resep,
                $request->user()->id,
                $bypass,
                $request->input('alasan_bypass'),
            );
        } catch (PelanggaranKeselamatanException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Resep diverifikasi.');
    }

    /**
     * Batalkan resep.
     *
     * Bila obat sudah pernah diserahkan, stok dikembalikan. Catatan wajib karena
     * menjadi alasan pada ledger stok, bukan sekadar keterangan antarmuka.
     */
    public function batalkan(Request $request, Resep $resep)
    {
        Gate::authorize('apotek.resep_batal');

        $data = $request->validate([
            'catatan' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'catatan.required' => 'Keterangan pembatalan wajib diisi.',
            'catatan.min' => 'Keterangan pembatalan minimal 5 karakter.',
        ]);

        try {
            $hasil = $this->pembatal->batalkan($resep, $request->user()->id, $data['catatan']);
        } catch (PelanggaranKeselamatanException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        if ($hasil['dikembalikan'] === []) {
            return back()->with('success', 'Resep dibatalkan.');
        }

        return back()->with(
            'success',
            'Resep dibatalkan dan stok obat dikembalikan ke '.count($hasil['dikembalikan']).' batch.',
        );
    }
}
