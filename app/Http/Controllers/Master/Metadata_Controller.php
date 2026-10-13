<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Master\Metadata\DepoLayananFarmasi;
use App\Models\Master\Metadata\IcdOMorfologi;
use App\Models\Master\Metadata\IcdOTopografi;
use App\Models\Master\Metadata\JenisWilayah;
use App\Models\Master\Metadata\Negara;
use App\Models\Master\Metadata\Ppk;
use App\Models\Master\Metadata\PpnPenjualan;
use App\Models\Master\Metadata\Rekening;
use App\Models\Master\Metadata\SnomedCt;
use App\Models\Master\Metadata\TempatLahir;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Pengelolaan master metadata referensi.
 *
 * Satu controller menangani banyak kategori metadata (SNOMED CT, ICD-O,
 * negara, PPN, rekening, dan semacamnya) melalui pemetaan slug kategori
 * ke model, kolom kunci untuk updateOrCreate, aturan validasi, serta
 * daftar kolom yang ditampilkan pada halaman.
 */
class Metadata_Controller extends Controller
{
    /**
     * Pemetaan slug kategori ke kelas model.
     *
     * @var array<string, class-string>
     */
    protected static array $kategori = [
        'snomed' => SnomedCt::class,
        'icd-o-morfologi' => IcdOMorfologi::class,
        'icd-o-topografi' => IcdOTopografi::class,
        'negara' => Negara::class,
        'tempat-lahir' => TempatLahir::class,
        'jenis-wilayah' => JenisWilayah::class,
        'ppn' => PpnPenjualan::class,
        'rekening' => Rekening::class,
        'ppk' => Ppk::class,
        'depo-farmasi' => DepoLayananFarmasi::class,
    ];

    /**
     * Aturan validasi per kategori.
     *
     * @var array<string, array<string, array<int, string>>>
     */
    protected static array $validasi = [
        'snomed' => [
            'kode' => ['required', 'string', 'max:20'],
            'deskripsi' => ['nullable', 'string'],
            'aktif' => ['nullable', 'boolean'],
        ],
        'icd-o-morfologi' => [
            'kode' => ['required', 'string', 'max:20'],
            'deskripsi' => ['nullable', 'string'],
        ],
        'icd-o-topografi' => [
            'kode' => ['required', 'string', 'max:20'],
            'deskripsi' => ['nullable', 'string'],
        ],
        'negara' => [
            'kode' => ['required', 'string', 'max:2'],
            'nama' => ['required', 'string', 'max:100'],
        ],
        'tempat-lahir' => [
            'nama' => ['required', 'string', 'max:150'],
        ],
        'jenis-wilayah' => [
            'nama' => ['required', 'string', 'max:60'],
        ],
        'ppn' => [
            'persen' => ['required', 'numeric', 'min:0', 'max:9999.99'],
            'berlaku_mulai' => ['required', 'date'],
            'aktif' => ['nullable', 'boolean'],
        ],
        'rekening' => [
            'kode' => ['required', 'string', 'max:30'],
            'nama' => ['required', 'string', 'max:120'],
            'bank' => ['nullable', 'string', 'max:60'],
        ],
        'ppk' => [
            'kode' => ['required', 'string', 'max:12'],
            'nama' => ['nullable', 'string', 'max:150'],
            'wilayah' => ['nullable', 'string', 'max:60'],
        ],
        'depo-farmasi' => [
            'nama' => ['required', 'string', 'max:120'],
            'aktif' => ['nullable', 'boolean'],
        ],
    ];

    /**
     * Kolom kunci untuk mencocokkan baris pada updateOrCreate.
     *
     * @var array<string, string[]>
     */
    protected static array $kunciUnik = [
        'snomed' => ['kode'],
        'icd-o-morfologi' => ['kode'],
        'icd-o-topografi' => ['kode'],
        'negara' => ['kode'],
        'tempat-lahir' => ['nama'],
        'jenis-wilayah' => ['nama'],
        'ppn' => ['berlaku_mulai'],
        'rekening' => ['kode'],
        'ppk' => ['kode'],
        'depo-farmasi' => ['nama'],
    ];

    /**
     * Daftar kolom yang tampil pada halaman, beserta header kolomnya.
     *
     * @var array<string, array<string, string>>
     */
    protected static array $fields = [
        'snomed' => ['kode' => 'Kode', 'deskripsi' => 'Deskripsi', 'aktif' => 'Aktif'],
        'icd-o-morfologi' => ['kode' => 'Kode', 'deskripsi' => 'Deskripsi'],
        'icd-o-topografi' => ['kode' => 'Kode', 'deskripsi' => 'Deskripsi'],
        'negara' => ['kode' => 'Kode Negara', 'nama' => 'Nama Negara'],
        'tempat-lahir' => ['nama' => 'Nama Tempat Lahir'],
        'jenis-wilayah' => ['nama' => 'Nama Jenis Wilayah'],
        'ppn' => ['persen' => 'Persen', 'berlaku_mulai' => 'Berlaku Mulai', 'aktif' => 'Aktif'],
        'rekening' => ['kode' => 'Kode', 'nama' => 'Nama', 'bank' => 'Bank'],
        'ppk' => ['kode' => 'Kode PPK', 'nama' => 'Nama', 'wilayah' => 'Wilayah'],
        'depo-farmasi' => ['nama' => 'Nama Depo', 'aktif' => 'Aktif'],
    ];

    /**
     * Kelas model untuk kategori yang valid, atau null bila kategori tidak dikenal.
     */
    protected static function kelas(string $kategori): ?string
    {
        return self::$kategori[$kategori] ?? null;
    }

    public function index(Request $request, string $kategori)
    {
        Gate::authorize('master_data.view');

        $model = self::kelas($kategori);

        if ($model === null) {
            abort(404);
        }

        return Inertia::render('module/master/metadata/index', [
            'kategori' => $kategori,
            'daftar' => $model::query()->latest('id')->paginate(25),
            'fields' => self::$fields[$kategori] ?? [],
        ]);
    }

    public function store(Request $request, string $kategori)
    {
        Gate::authorize('master_data.view');

        $model = self::kelas($kategori);
        $aturan = self::$validasi[$kategori] ?? [];

        if ($model === null || $aturan === []) {
            abort(404);
        }

        $data = $request->validate($aturan);

        $model::updateOrCreate(
            $request->only(self::$kunciUnik[$kategori] ?? []),
            $data
        );

        return redirect()->back()->with('success', 'Data master berhasil disimpan');
    }

    public function destroy(Request $request, string $kategori, int $id)
    {
        Gate::authorize('master_data.view');

        $model = self::kelas($kategori);

        if ($model === null) {
            abort(404);
        }

        $model::findOrFail($id)->delete();

        return redirect()->back()->with('success', 'Data master berhasil dihapus');
    }
}
