<?php

namespace App\Http\Controllers\Module\Pelayanan;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Module\Integrasi\BPJS\Pcare_Controller;
use App\Http\Controllers\Module\Integrasi\BPJS\Ws_Pcare_Controller;
use App\Models\Module\Master\Data\Medis\Alergi;
use App\Models\Module\Master\Data\Medis\Htt_Pemeriksaan;
use App\Models\Module\Master\Data\Medis\Icd10;
use App\Models\Module\Master\Data\Medis\Icd9;
use App\Models\Module\Master\Data\Medis\Jenis_Diet;
use App\Models\Module\Master\Data\Medis\Makanan;
use App\Models\Module\Master\Data\Medis\Penggunaan_Obat;
use App\Models\Module\Master\Data\Medis\Poli;
use App\Models\Module\Master\Data\Medis\Tindakan;
use App\Models\Module\Pasien\Pasien_History;
use App\Models\Module\Pelayanan\Gcs\Gcs_Eye;
use App\Models\Module\Pelayanan\Gcs\Gcs_Kesadaran;
use App\Models\Module\Pelayanan\Gcs\Gcs_Motorik;
use App\Models\Module\Pelayanan\Gcs\Gcs_Verbal;
use App\Models\Module\Pelayanan\Pelayanan;
use App\Models\Module\Pelayanan\Pelayanan_So_Perawat;
use App\Models\Module\Pelayanan\Pelayanan_Soap_Bidan;
use App\Models\Module\Pelayanan\Pelayanan_Soap_Bidan_Diet;
use App\Models\Module\Pelayanan\Pelayanan_Soap_Bidan_Icd;
use App\Models\Module\Pelayanan\Pelayanan_Soap_Bidan_Obat;
use App\Models\Module\Pelayanan\Pelayanan_Soap_Bidan_Tindakan;
use App\Models\Module\Pelayanan\Pelayanan_Soap_Konfirmasi;
use App\Models\Module\Pelayanan\Pelayanan_Soap_Konfirmasi_File;
use App\Models\Module\Pelayanan\Pelayanan_status;
use App\Models\Module\Pemdaftaran\Pendaftaran;
use App\Models\Module\Pemdaftaran\Pendaftaran_status;
use App\Models\Module\SDM\Dokter;
use App\Models\Settings\Web_Setting;
use App\Services\PelayananStatusService;
use App\Services\Tarif\PenarikTarif;
use App\Traits\AtomicLock;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class Pelayanan_Soap_Bidan_Controller extends Controller
{
    public $PcareController;

    public $WsPcareController;

    public function __construct()
    {
        $this->PcareController = new Pcare_Controller;
        $this->WsPcareController = new Ws_Pcare_Controller;
    }

    /**
     * Save patient history to pasien_histories table
     */
    private function savePatientHistory($data, $type = 'soap_bidan')
    {
        try {
            $historyData = [
                'no_rm' => $data['nomor_rm'] ?? '',
                'nama' => $data['nama'] ?? '',
                'history' => [
                    'type' => $type,
                    'no_rawat' => $data['no_rawat'] ?? '',
                    'timestamp' => now()->toISOString(),
                    'data' => $data,
                ],
            ];

            // Enrich with doctor and clinic names for CPPT
            try {
                $noRawatForLookup = $historyData['history']['no_rawat'] ?? '';
                if (! empty($noRawatForLookup)) {
                    $pelayananForMeta = Pelayanan::with(['dokter.namauser'])
                        ->where('nomor_register', $noRawatForLookup)
                        ->first();
                    if ($pelayananForMeta) {
                        $dokterName = optional(optional($pelayananForMeta->dokter)->namauser)->name
                            ?? (optional($pelayananForMeta->dokter)->nama ?? null);
                        $klinikName = optional(Web_Setting::first())->nama;
                        if (! empty($dokterName)) {
                            $historyData['history']['dokter_name'] = $dokterName;
                            $historyData['history']['data']['dokter_name'] = $dokterName;
                        }
                        if (! empty($klinikName)) {
                            $historyData['history']['klinik_name'] = $klinikName;
                            $historyData['history']['data']['klinik_name'] = $klinikName;
                        }
                    }
                }
            } catch (\Exception $metaEx) {
                // ignore enrichment failure
            }

            Pasien_History::create($historyData);
        } catch (\Exception $e) {
            // Log error but don't fail the main operation
            Log::error('Failed to save patient history: '.$e->getMessage());
        }
    }

    /**
     * Display a listing of SOAP bidan data with pagination
     */
    public function index(Request $request): InertiaResponse
    {
        try {
            $today = Carbon::today();
            $search = $request->input('search', '');
            $perPage = $request->input('per_page', 25);

            // Ambil ID poli KIA (robust: berdasarkan kode 'K' atau nama mengandung 'KIA')
            $kiaPoliIds = Poli::where(function ($q) {
                $q->where('kode', 'K')->orWhere('nama', 'like', '%KIA%');
            })->pluck('id');

            // Ambil ID bidan/dokter berdasarkan user yang login
            $userId = Auth::id();
            $bidan = Dokter::where('users', $userId)->first();

            // Ambil data dari Pelayanan, difilter poli KIA dan status perawat selesai
            $query = Pelayanan::with(['pasien', 'poli', 'dokter.namauser', 'pendaftaran.penjamin'])
                ->whereDate('tanggal_kujungan', '=', $today)
                ->whereIn('poli_id', $kiaPoliIds)
                ->whereHas('status', function ($q) {
                    $q->where('status_perawat', '>=', 2);
                });

            // Filter berdasarkan bidan yang login jika user adalah bidan
            if ($bidan) {
                $query->where('dokter_id', $bidan->id);
            }

            // Search filter
            if (! empty($search)) {
                $query->where(function ($q) use ($search) {
                    $q->where('nomor_rm', 'like', '%'.$search.'%')
                        ->orWhere('nomor_register', 'like', '%'.$search.'%')
                        ->orWhereHas('pasien', function ($pasienQuery) use ($search) {
                            $pasienQuery->where('nama', 'like', '%'.$search.'%');
                        });
                });
            }

            // Get paginated data
            $query->orderBy('created_at', 'desc');
            $pendaftaransPaginated = $query->paginate($perPage);

            $nomorRegisters = collect($pendaftaransPaginated->items())->pluck('nomor_register')->all();

            $statusMap = Pelayanan_status::whereIn('nomor_register', $nomorRegisters)
                ->get()->keyBy('nomor_register');

            // Cek apakah pasien memiliki ICD-10 dengan perlu_rujuk = 'YA'
            // Menggunakan Icd Bidan
            $perluRujuk = Pelayanan_Soap_Bidan_Icd::whereIn('no_rawat', $nomorRegisters)
                ->whereHas('icd10', function ($q) {
                    $q->where('perlu_rujuk', 'YA');
                })
                ->pluck('no_rawat')
                ->unique()
                ->all();

            $pelayananData = [];
            foreach ($pendaftaransPaginated->items() as $p) {
                $ps = $statusMap->get($p->nomor_register);
                $statusDaftar = (int) optional($ps)->status_daftar ?? 0;
                $statusPerawat = (int) optional($ps)->status_perawat ?? 0;
                $statusBidan = (int) optional($ps)->status_bidan ?? 0;

                $tindakan = 'panggil';
                if ($statusDaftar >= 2 && $statusPerawat >= 2) {
                    if ($statusBidan === 0) {
                        $tindakan = 'panggil';
                    } elseif ($statusBidan === 1) {
                        $tindakan = 'soap';
                    } elseif ($statusBidan === 2) {
                        $tindakan = 'edit';
                    } elseif ($statusBidan === 3) {
                        $tindakan = 'half_complete';
                    } elseif ($statusBidan === 4) {
                        $tindakan = 'Complete';
                    }
                }

                $pelayananData[] = [
                    'id' => $p->id,
                    'nomor_rm' => $p->nomor_rm,
                    'nomor_register' => $p->nomor_register,
                    'tanggal_kujungan' => $p->tanggal_kujungan,
                    'poli_id' => $p->poli_id,
                    'bidan_id' => $p->dokter_id,
                    'tindakan_button' => $tindakan,
                    'perlu_rujuk' => in_array($p->nomor_register, $perluRujuk),
                    'pasien' => [
                        'nama' => optional($p->pasien)->nama ?? '-',
                    ],
                    'poli' => [
                        'nama' => optional($p->poli)->nama ?? '-',
                    ],
                    'bidan' => [
                        'id' => $p->dokter_id,
                        'namauser' => [
                            'name' => optional(optional($p->dokter)->namauser)->name ?? (optional($p->dokter)->nama ?? '-'),
                        ],
                    ],
                    'penjamin' => optional($p->pendaftaran->penjamin)->nama ?? '-',
                    'pendaftaran' => [
                        'antrian' => optional($p->pendaftaran)->antrian ?? '-',
                    ],
                    'status_daftar' => $statusDaftar,
                    'status_perawat' => $statusPerawat,
                    'status_bidan' => $statusBidan,
                    'can_call' => ($statusDaftar >= 2 && $statusPerawat >= 2 && $statusBidan === 0),
                ];
            }

            // Build paginated response
            $paginatedData = [
                'data' => $pelayananData,
                'current_page' => $pendaftaransPaginated->currentPage(),
                'last_page' => $pendaftaransPaginated->lastPage(),
                'per_page' => $pendaftaransPaginated->perPage(),
                'total' => $pendaftaransPaginated->total(),
            ];

            return Inertia::render('module/pelayanan/soap-bidan/index', [
                'pelayananData' => $paginatedData,
                'filters' => [
                    'search' => $search,
                    'per_page' => $perPage,
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Gagal memuat data SOAP Bidan: '.$e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);

            return Inertia::render('module/pelayanan/soap-bidan/index', [
                'pelayananData' => [
                    'data' => [],
                    'current_page' => 1,
                    'last_page' => 1,
                    'per_page' => 25,
                    'total' => 0,
                ],
                'filters' => [
                    'search' => '',
                    'per_page' => 25,
                ],
                'flash' => ['error' => 'Gagal memuat data: '.$e->getMessage()],
            ]);
        }
    }

    /**
     * Display the SOAP bidan page for a specific patient
     */
    public function show(Request $request, $norawat): InertiaResponse|RedirectResponse
    {
        try {
            $nomor_register = base64_decode($norawat);

            // Get patient data
            $pelayanan = Pelayanan::with(['pasien', 'pendaftaran.penjamin'])
                ->where('nomor_register', $nomor_register)
                ->first();

            // Get SOAP bidan data (may be null for create mode)
            $soapDokter = Pelayanan_Soap_Bidan::where('no_rawat', $nomor_register)->first();

            // Get existing diet data
            $existingDietData = Pelayanan_Soap_Bidan_Diet::where('no_rawat', $nomor_register)->get();

            // Prefill: saved ICDs, tindakan, and obat - combined ICD10 and ICD9 in single row
            $savedIcd = Pelayanan_Soap_Bidan_Icd::where('no_rawat', $nomor_register)->first();
            $savedIcd10 = [];
            $savedIcd9 = [];

            if ($savedIcd) {
                // If ICD10 exists, add to savedIcd10 array
                if ($savedIcd->kode_icd10) {
                    $savedIcd10[] = [
                        'kode' => $savedIcd->kode_icd10,
                        'nama' => $savedIcd->nama_icd10,
                        'priority' => $savedIcd->priority_icd10,
                    ];
                }

                // If ICD9 exists, add to savedIcd9 array
                if ($savedIcd->kode_icd9) {
                    $savedIcd9[] = [
                        'kode' => $savedIcd->kode_icd9,
                        'nama' => $savedIcd->nama_icd9,
                    ];
                }
            }

            $savedTindakan = Pelayanan_Soap_Bidan_Tindakan::where('no_rawat', $nomor_register)
                ->select('kode_tindakan as kode', 'jenis_tindakan as nama', 'kategori_tindakan as kategori', 'jenis_pelaksana as pelaksana', 'harga')
                ->get();

            $savedObat = Pelayanan_Soap_Bidan_Obat::where('no_rawat', $nomor_register)
                ->select('penanda', 'nama_obat', 'instruksi', 'signa', 'satuan_gudang', 'penggunaan')
                ->get();

            // Get SO Perawat data to display hasil perawat on bidan's page
            $soPerawat = Pelayanan_So_Perawat::where('no_rawat', $nomor_register)->first();

            // Guard akses pemeriksaan bidan: daftar harus 2 dan perawat 2
            $status = app(PelayananStatusService::class)->ambilStatus($nomor_register);
            $statusDaftar = $status['status_daftar'];
            $statusPerawat = $status['status_perawat'];
            if ($statusDaftar < 2 || $statusPerawat < 2) {
                return redirect()
                    ->route('pelayanan.soap-bidan.index')
                    ->with('error', 'Tahap pendaftaran/perawat belum selesai');
            }

            // Jika bidan mulai memeriksa (dibuka halaman ini), tandai bidan berjalan
            if (($status['status_bidan'] ?? 0) === 0) {
                app(PelayananStatusService::class)->tandaiBidanBerjalan($nomor_register); // =1
            }

            // Jika data pasien tidak ditemukan, kembalikan ke index dengan pesan
            if (! $pelayanan) {
                return redirect()
                    ->route('pelayanan.soap-bidan.index')
                    ->with('error', 'Data pasien tidak ditemukan');
            } else {
                // Calculate age in readable format (simplified)
                $umur = '0 Tahun';
                if ($pelayanan->pasien && $pelayanan->pasien->tanggal_lahir) {
                    $birthDate = Carbon::parse($pelayanan->pasien->tanggal_lahir);
                    $now = Carbon::now();

                    $interval = $birthDate->diff($now);
                    $years = $interval->y;
                    $months = $interval->m;
                    $days = $interval->d;

                    $umur = $years.' Tahun';
                    if ($months > 0) {
                        $umur .= ' '.$months.' Bulan';
                    }
                    if ($days > 0) {
                        $umur .= ' '.$days.' Hari';
                    }
                }

                // Format gender
                $jenis_kelamin_raw = $pelayanan->pasien->seks ?? ($soapDokter->seks ?? '');
                $jenis_kelamin = '';
                if ($jenis_kelamin_raw == '1' || $jenis_kelamin_raw == 'L' || $jenis_kelamin_raw == 'Laki-laki') {
                    $jenis_kelamin = 'Laki-laki';
                } elseif ($jenis_kelamin_raw == '2' || $jenis_kelamin_raw == 'P' || $jenis_kelamin_raw == 'Perempuan') {
                    $jenis_kelamin = 'Perempuan';
                } else {
                    $jenis_kelamin = $jenis_kelamin_raw; // fallback to original value
                }

                // Prepare patient data
                $patientData = [
                    'nomor_rm' => $pelayanan->nomor_rm,
                    'nama' => $pelayanan->pasien->nama ?? ($soapDokter->nama ?? ''),
                    'nomor_register' => $pelayanan->nomor_register,
                    'jenis_kelamin' => $jenis_kelamin,
                    'penjamin' => optional($pelayanan->pendaftaran->penjamin)->nama ?? ($soapDokter->penjamin ?? ''),
                    'tanggal_lahir' => $pelayanan->pasien->tanggal_lahir ?? ($soapDokter->tanggal_lahir ?? ''),
                    'umur' => $umur,
                    'pst_prol' => $pelayanan->pasien->pst_prol ?? '',
                    'pst_prb' => $pelayanan->pasien->pst_prb ?? '',
                ];
            }

            // Get related data
            $gcsEye = Gcs_Eye::all();
            $gcsVerbal = Gcs_Verbal::all();
            $gcsMotorik = Gcs_Motorik::all();
            $gcsKesadaran = Gcs_Kesadaran::all();

            // Get HTT data
            $httPemeriksaan = Htt_Pemeriksaan::with('htt_subpemeriksaans')->get();

            // Get ICD data
            $icd10 = Icd10::all();
            $icd9 = Icd9::all();

            // Get Diet master data
            $jenisDiet = Jenis_Diet::all();
            $makanan = Makanan::all();

            // Get Tindakan master data — harga dari matriks tarif SK dulu
            // (kepatuhan #16), master tindakan hanya fallback.
            $tindakan = app(PenarikTarif::class)
                ->lengkapiHarga(
                    Tindakan::query()->orderBy('nama')->get(),
                    optional(optional($pelayanan->pendaftaran)->penjamin)->id,
                );

            // Get Alergi master data
            $alergiData = Alergi::all();
            if ($alergiData->isEmpty()) {
                try {
                    $alergiData = DB::table('alergi')->get();
                } catch (\Exception $e) {
                    // ignore fallback failure
                }
            }

            return Inertia::render('module/pelayanan/soap-bidan/pemeriksaan', [
                'pelayanan' => $patientData,
                'soap_dokter' => $soapDokter, // null for create mode, data for edit mode
                'so_perawat' => $soPerawat,
                'existing_diet_data' => $existingDietData,
                'gcs_eye' => $gcsEye,
                'gcs_verbal' => $gcsVerbal,
                'gcs_motorik' => $gcsMotorik,
                'gcs_kesadaran' => $gcsKesadaran,
                'htt_pemeriksaan' => $httPemeriksaan,
                'icd10' => $icd10,
                'icd9' => $icd9,
                'jenis_diet' => $jenisDiet,
                'makanan' => $makanan,
                'tindakan' => $tindakan,
                'alergi_data' => $alergiData,
                'norawat' => $norawat,
                // Prefill bundles for edit mode
                'saved_icd10' => $savedIcd10,
                'saved_icd9' => $savedIcd9,
                'tindakan_list_saved' => $savedTindakan,
                'obat_saved' => $savedObat,
                // Provide penggunaan obat master list to frontend (model-based, no API)
                'penggunaan_obat' => Penggunaan_Obat::select('id', 'nama')->orderBy('nama')->get(),
            ]);
        } catch (\Exception $e) {
            return Inertia::render('module/pelayanan/soap-bidan/index', [
                'pelayanan' => [],
                'flash' => ['error' => 'Gagal memuat data pemeriksaan: '.$e->getMessage()],
            ]);
        }
    }

    /**
     * Save diet data to Pelayanan_Soap_Dokter_Diet table
     */
    private function saveDietData($dietList, $validated)
    {
        if (! empty($dietList)) {
            // Upsert diet data (prevent duplicate on edit)
            foreach ($dietList as $diet) {
                Pelayanan_Soap_Bidan_Diet::updateOrCreate(
                    [
                        'no_rawat' => $validated['no_rawat'],
                        'jenis_diet' => $diet['jenis_diet'] ?? '',
                        'jenis_diet_makanan' => $diet['jenis_diet_makanan'] ?? '',
                        'jenis_diet_makanan_tidak' => $diet['jenis_diet_makanan_tidak'] ?? '',
                    ],
                    [
                        'nomor_rm' => $validated['nomor_rm'],
                        'nama' => $validated['nama'],
                        'seks' => $validated['seks'],
                        'penjamin' => $validated['penjamin'],
                        'tanggal_lahir' => $validated['tanggal_lahir'],
                    ]
                );
            }
        }
    }

    /**
     * Store new SOAP bidan data
     */
    public function store(Request $request): RedirectResponse
    {
        try {
            $validated = $request->validate([
                'nomor_rm' => 'required|string',
                'nama' => 'required|string',
                'no_rawat' => 'required|string',
                'sex' => 'nullable|string',
                'seks' => 'nullable|string',
                'penjamin' => 'nullable|string',
                'tanggal_lahir' => 'nullable|date',
                'umur' => 'nullable|string',
                'sistol' => 'nullable|string',
                'distol' => 'nullable|string',
                // Konteks kepatuhan harga (#16): penjamin & kelas kunjungan.
                'penjamin_id' => 'nullable|integer',
                'kelas_rawat' => 'nullable|in:1,2,3',
                'tensi' => 'nullable|string',
                'suhu' => 'nullable|string',
                'nadi' => 'nullable|string',
                'rr' => 'nullable|string',
                'tinggi' => 'nullable|string',
                'berat' => 'nullable|string',
                'spo2' => 'nullable|string',
                'lingkar_perut' => 'nullable|string',
                'nilai_bmi' => 'nullable|string',
                'status_bmi' => 'nullable|string',
                'jenis_alergi' => 'nullable|string',
                'alergi' => 'nullable|string',
                'eye' => 'nullable|string',
                'verbal' => 'nullable|string',
                'motorik' => 'nullable|string',
                'htt' => 'nullable|string',
                'anamnesa' => 'nullable|string',
                'assesmen' => 'nullable|string',
                'expertise' => 'nullable|string',
                'evaluasi' => 'nullable|string',
                'plan' => 'nullable|string',
                'status_apotek' => 'nullable|integer',
                'status_apotek' => 'nullable|integer',
                'diet_jenis' => 'nullable|array',
                'diet_anjuran' => 'nullable|array',
                'diet_pantangan' => 'nullable|array',
                'tindakan_kode' => 'nullable|array',
                'tindakan_nama' => 'nullable|array',
                'tindakan_pelaksana' => 'nullable|array',
                'tindakan_harga' => 'nullable|array',
                'tableData' => 'nullable|string',
                'icd10_code' => 'nullable|array',
                'icd10_name' => 'nullable|array',
                'icd10_priority' => 'nullable|array',
                'icd9_code' => 'nullable|array',
                'icd9_name' => 'nullable|array',
                'tindakan_kategori' => 'nullable|array',
                'resep_data' => 'nullable|string',
            ]);

            // Konteks kepatuhan harga (#16): tarik id penjamin dari kunjungan bila
            // front-end tidak mengirim.
            $idPenjaminKunjungan = $validated['penjamin_id'] ?? optional(
                optional(Pelayanan::where('nomor_register', $validated['no_rawat'])->first())->pendaftaran
            )?->penjamin?->id;
            $kelasRawatKunjungan = $validated['kelas_rawat'] ?? null;

            // Extract diet data
            $dietList = [];
            if (! empty($validated['diet_jenis']) && is_array($validated['diet_jenis'])) {
                foreach ($validated['diet_jenis'] as $index => $jenis) {
                    if (! empty($jenis)) {
                        $dietList[] = [
                            'jenis_diet' => $jenis,
                            'jenis_diet_makanan' => $validated['diet_anjuran'][$index] ?? '',
                            'jenis_diet_makanan_tidak' => $validated['diet_pantangan'][$index] ?? '',
                        ];
                    }
                }
            }

            // Extract obat data
            $obatData = [];
            if (! empty($validated['resep_data'])) {
                $obatData = json_decode($validated['resep_data'], true) ?? [];
            }

            // Set status_apotek based on resep_data presence
            $validated['status_apotek'] = empty($obatData) ? 1 : 0;

            // Extract ICD data
            $icd10Data = [];
            if (! empty($validated['icd10_code']) && is_array($validated['icd10_code'])) {
                foreach ($validated['icd10_code'] as $index => $code) {
                    $icd10Data[] = [
                        'code' => $code,
                        'name' => $validated['icd10_name'][$index] ?? '',
                        'priority' => $validated['icd10_priority'][$index] ?? '',
                    ];
                }
            }

            $icd9Data = [];
            if (! empty($validated['icd9_code']) && is_array($validated['icd9_code'])) {
                foreach ($validated['icd9_code'] as $index => $code) {
                    $icd9Data[] = [
                        'code' => $code,
                        'name' => $validated['icd9_name'][$index] ?? '',
                        'priority' => $validated['icd9_priority'][$index] ?? '',
                    ];
                }
            }

            // Extract tindakan data
            $tindakanData = [];
            if (! empty($validated['tindakan_nama']) && is_array($validated['tindakan_nama'])) {
                // Frontend sends tindakan data as separate arrays that need to be grouped by index
                // Each tindakan has kode, nama, kategori, pelaksana, and harga at the same index
                $count = count($validated['tindakan_nama']);
                for ($i = 0; $i < $count; $i++) {
                    $tindakanData[] = [
                        'kode' => $validated['tindakan_kode'][$i] ?? '',
                        'nama' => $validated['tindakan_nama'][$i] ?? '',
                        'kategori' => $validated['tindakan_kategori'][$i] ?? '',
                        'pelaksana' => $validated['tindakan_pelaksana'][$i] ?? '',
                        'harga' => $validated['tindakan_harga'][$i] ?? '0',
                    ];
                }
            }

            if (isset($validated['sex']) && ! isset($validated['seks'])) {
                $validated['seks'] = $validated['sex'];
                unset($validated['sex']);
            }

            // Set default value for status_apotek if not set
            if (! isset($validated['status_apotek'])) {
                $validated['status_apotek'] = 0; // skip apotek for now
            }

            // Remove diet, obat, ICD, and tindakan fields from main validated data
            unset($validated['diet_jenis'], $validated['diet_anjuran'], $validated['diet_pantangan']);
            unset($validated['resep_data']);
            unset($validated['icd10_code'], $validated['icd10_name'], $validated['icd10_priority']);
            unset($validated['icd9_code'], $validated['icd9_name']);
            unset($validated['tindakan_kode'], $validated['tindakan_nama'], $validated['tindakan_kategori'], $validated['tindakan_pelaksana'], $validated['tindakan_harga']);

            // If tensi empty but sistol/distol present, compose it
            if ((empty($validated['tensi']) || $validated['tensi'] === null)
                && ! empty($validated['sistol']) && ! empty($validated['distol'])
            ) {
                $validated['tensi'] = $validated['sistol'].'/'.$validated['distol'];
            }

            // Normalisasi tableData jika datang sebagai string JSON (fallback)
            if (! empty($validated['tableData']) && is_string($validated['tableData'])) {
                $decoded = json_decode($validated['tableData'], true);
                $validated['tableData'] = is_array($decoded) ? $decoded : [];
            }

            // Create or update SOAP bidan record using updateOrCreate
            $soapDokter = Pelayanan_Soap_Bidan::updateOrCreate(
                ['no_rawat' => $validated['no_rawat']], // Prevent duplicate
                $validated
            );

            // Save diet records to Pelayanan_Soap_Bidan_Diet table
            if ($soapDokter) {
                $this->saveDietData($dietList, $validated);
            }

            // Save ICD data to pelayanan_soap_dokter_icds table (upsert) - combined ICD10 and ICD9 in single row
            if ($soapDokter && (! empty($icd10Data) || ! empty($icd9Data))) {
                // Get the first ICD10 and ICD9 data to combine in one row
                $icd10 = ! empty($icd10Data) ? $icd10Data[0] : null;
                $icd9 = ! empty($icd9Data) ? $icd9Data[0] : null;

                // Save combined ICD data in single row
                Pelayanan_Soap_Bidan_Icd::updateOrCreate([
                    'no_rawat' => $validated['no_rawat'],
                ], [
                    'nomor_rm' => $validated['nomor_rm'],
                    'nama' => $validated['nama'],
                    'seks' => $validated['seks'],
                    'penjamin' => $validated['penjamin'],
                    'tanggal_lahir' => $validated['tanggal_lahir'],
                    'kode_icd10' => $icd10['code'] ?? null,
                    'nama_icd10' => $icd10['name'] ?? null,
                    'priority_icd10' => $icd10['priority'] ?? null,
                    'kode_icd9' => $icd9['code'] ?? null,
                    'nama_icd9' => $icd9['name'] ?? null,
                ]);
            }

            // Save tindakan data to pelayanan_soap_dokter_tindakans table (upsert)
            if ($soapDokter) {
                if (! empty($tindakanData)) {
                    // Cleaner: Delete dummy record (kode_tindakan is null) if it exists
                    Pelayanan_Soap_Bidan_Tindakan::where('no_rawat', $validated['no_rawat'])
                        ->whereNull('kode_tindakan')
                        ->delete();

                    // Save tindakan data
                    foreach ($tindakanData as $tindakan) {
                        // Handle multiple pelaksana if needed
                        $jenisPelaksana = is_array($tindakan['pelaksana']) ? implode(', ', $tindakan['pelaksana']) : $tindakan['pelaksana'];

                        // Jejak kepatuhan harga reguler (#16).
                        $jejak = app(PenarikTarif::class)->jejakBarisSoap(
                            (string) $tindakan['kode'],
                            $tindakan['harga'] !== null ? (float) $tindakan['harga'] : null,
                            $idPenjaminKunjungan,
                            $kelasRawatKunjungan,
                        );

                        Pelayanan_Soap_Bidan_Tindakan::updateOrCreate([
                            'no_rawat' => $validated['no_rawat'],
                            'kode_tindakan' => $tindakan['kode'],
                        ], [
                            'nomor_rm' => $validated['nomor_rm'],
                            'nama' => $validated['nama'],
                            'seks' => $validated['seks'],
                            'penjamin' => $validated['penjamin'],
                            'tanggal_lahir' => $validated['tanggal_lahir'],
                            'jenis_tindakan' => $tindakan['nama'],
                            'kategori_tindakan' => $tindakan['kategori'],
                            'jenis_pelaksana' => $jenisPelaksana,
                            'harga' => $tindakan['harga'],
                            'sumber_tarif' => $jejak['sumber_tarif'],
                            'nomor_sk' => $jejak['nomor_sk'],
                            'tanggal_sk' => $jejak['tanggal_sk'],
                            'status_kasir' => '0', // Default status
                        ]);
                    }
                } else {
                    // Jika tidak ada tindakan, buat dummy record agar masuk kasir dengan status 0
                    Pelayanan_Soap_Bidan_Tindakan::updateOrCreate([
                        'no_rawat' => $validated['no_rawat'],
                        'kode_tindakan' => null,
                    ], [
                        'nomor_rm' => $validated['nomor_rm'],
                        'nama' => $validated['nama'],
                        'seks' => $validated['seks'],
                        'penjamin' => $validated['penjamin'],
                        'tanggal_lahir' => $validated['tanggal_lahir'],
                        'jenis_tindakan' => null,
                        'kategori_tindakan' => null,
                        'jenis_pelaksana' => null,
                        'harga' => null,
                        'status_kasir' => '0',
                    ]);
                }
            }

            // Save obat data to pelayanan_soap_bidan_obats table (sync: delete then insert all)
            if ($soapDokter) {
                // Always sync obat to reflect latest state from client
                Pelayanan_Soap_Bidan_Obat::where('no_rawat', $validated['no_rawat'])->delete();
                if (! empty($obatData)) {
                    $rows = [];
                    foreach ($obatData as $obat) {
                        if (empty($obat['nama_obat'])) {
                            continue;
                        }
                        $rows[] = [
                            'no_rawat' => $validated['no_rawat'],
                            'nomor_rm' => $validated['nomor_rm'],
                            'nama' => $validated['nama'],
                            'seks' => $validated['seks'],
                            'penjamin' => $validated['penjamin'],
                            'tanggal_lahir' => $validated['tanggal_lahir'],
                            'penanda' => $obat['penanda'] ?? '',
                            'racikan_id' => $obat['racikan_id'] ?? null,
                            'nama_racikan' => $obat['nama_racikan'] ?? null,
                            'nama_obat' => $obat['nama_obat'] ?? '',
                            'jumlah_diberikan' => $obat['jumlah_diberikan'] ?? null,
                            'instruksi' => $obat['instruksi'] ?? '',
                            'signa' => $obat['signa'] ?? '',
                            'signa_deskriptif' => $obat['signa_deskriptif'] ?? null,
                            'satuan_gudang' => $obat['satuan_gudang'] ?? '',
                            'satuan_signa' => $obat['satuan_signa'] ?? null,
                            'penggunaan' => $obat['penggunaan'] ?? '',
                            'dtd' => $obat['dtd'] ?? null,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];
                    }
                    if (! empty($rows)) {
                        Pelayanan_Soap_Bidan_Obat::insert($rows);
                    }
                }
            }

            // Set status bidan berjalan saat simpan pertama
            app(PelayananStatusService::class)->tandaiBidanBerjalan($validated['no_rawat']);
            // Permintaan: saat create juga langsung tandai bidan selesai tahap pemeriksaan (2)
            app(PelayananStatusService::class)->tandaiBidanSelesai($validated['no_rawat']);

            Log::info('Bidan Store check BPJS', ['penjamin' => $validated['penjamin'] ?? '']);
            if (str_contains(strtoupper($validated['penjamin']), 'BPJS')) {
                $pelayanan = Pelayanan::with(['pasien', 'pendaftaran.penjamin'])->where('nomor_register', $validated['no_rawat'])->first();

                // Removed global timezone setting to avoid side effects
                $Timestamp = strval(time() - strtotime('1970-01-01 00:00:00'));
                $newTimestamp = $Timestamp * 1000;

                $databpjsws = [
                    'tanggalperiksa' => Carbon::parse($pelayanan->pendaftaran->tanggal_kujungan)->format('Y-m-d'),
                    'kodepoli' => $pelayanan->pendaftaran->poli->kode,
                    'nomorkartu' => $pelayanan->pasien->no_bpjs,
                    'status' => 1,
                    'waktu' => $newTimestamp,
                ];

                // 1) Update antrian (sesuai permintaan user: simpan = update_antrian/panggil)
                Log::info('BPJS (bidan) update_antrian request', [
                    'no_rawat' => $validated['no_rawat'] ?? null,
                    'payload' => $databpjsws,
                ]);
                $bpjsUpdateResponse = $this->WsPcareController->update_antrian($databpjsws);
                if ($bpjsUpdateResponse instanceof JsonResponse) {
                    $bpjsUpdateBody = $bpjsUpdateResponse->getData(true);
                    Log::info('BPJS (bidan) update_antrian response', [
                        'no_rawat' => $validated['no_rawat'] ?? null,
                        'response' => $bpjsUpdateBody,
                    ]);
                    if (($bpjsUpdateBody['status'] ?? '') === 'error') {
                        Log::warning('BPJS (bidan) update_antrian error', [
                            'no_rawat' => $validated['no_rawat'] ?? null,
                            'message' => $bpjsUpdateBody['message'] ?? 'Permintaan BPJS (update antrian) gagal',
                        ]);

                        return redirect()
                            ->back()
                            ->with('error', $bpjsUpdateBody['message'] ?? 'Permintaan BPJS (update antrian) gagal');
                    }
                }

                // Susun keluhan dari tableData.keluhanList => "keluhan durasi"
                $keluhanText = null;
                if (! empty($validated['tableData']) && is_array($validated['tableData'])) {
                    $keluhanList = $validated['tableData']['keluhanList'] ?? [];
                    if (is_array($keluhanList) && ! empty($keluhanList)) {
                        $parts = [];
                        foreach ($keluhanList as $entry) {
                            $keluhan = trim((string) ($entry['keluhan'] ?? ''));
                            $durasi = trim((string) ($entry['durasi'] ?? ''));
                            if ($keluhan !== '' || $durasi !== '') {
                                $text = trim($keluhan.' '.$durasi);
                                $parts[] = strtolower($text);
                            }
                        }
                        if (! empty($parts)) {
                            $keluhanText = implode(', ', $parts);
                        }
                    }
                }

                $databpjs = [
                    'kdProviderPeserta' => $pelayanan->pasien->kodeprovide,
                    'tglDaftar' => Carbon::parse($pelayanan->pendaftaran->tanggal_kujungan)->format('d-m-Y'),
                    'noKartu' => $pelayanan->pasien->no_bpjs,
                    'kdPoli' => $pelayanan->pendaftaran->poli->kode,
                    'keluhan' => $keluhanText,
                    'kunjSakit' => true,
                    'sistole' => (int) $validated['sistol'],
                    'diastole' => (int) $validated['distol'],
                    'beratBadan' => (int) $validated['berat'],
                    'tinggiBadan' => (int) $validated['tinggi'],
                    'respRate' => (int) $validated['rr'],
                    'lingkarPerut' => (int) $validated['lingkar_perut'],
                    'heartRate' => (int) $validated['nadi'],
                    'rujukBalik' => 0,
                    'kdTkp' => '10',
                ];

                Log::info('Bidan Store: add_pendaftaran payload constructed', $databpjs);

                // 2) Lalu lakukan add pendaftaran
                Log::info('BPJS (bidan) add_pendaftaran request', [
                    'no_rawat' => $validated['no_rawat'] ?? null,
                    'payload' => $databpjs,
                ]);
                $bpjsAddResponse = $this->PcareController->add_pendaftaran($databpjs);
                if ($bpjsAddResponse instanceof JsonResponse) {
                    $bpjsAddBody = $bpjsAddResponse->getData(true);
                    Log::info('BPJS (bidan) add_pendaftaran response', [
                        'no_rawat' => $validated['no_rawat'] ?? null,
                        'response' => $bpjsAddBody,
                    ]);
                    if (($bpjsAddBody['status'] ?? '') === 'error') {
                        Log::warning('BPJS (bidan) add_pendaftaran error', [
                            'no_rawat' => $validated['no_rawat'] ?? null,
                            'message' => $bpjsAddBody['message'] ?? 'Permintaan BPJS (add pendaftaran) gagal',
                        ]);

                        // Unblock redirect: allow flow to continue even if BPJS fails
                        // return redirect()->back()->with('error', ...) -> REMOVED
                    }
                }
                // 3) Lakukan add rujukan (add kunjungan/v1) - MOVED TO selesaiPasien
            }

            // Save to patient history with enriched assessment/plan context
            $historyPayload = $validated;
            // Pastikan no_rawat terisi untuk enrichment metadata
            $historyPayload['no_rawat'] = $validated['no_rawat'] ?? null;
            $historyPayload['assessment'] = [
                'diagnosis_icd10' => $icd10Data,
                'diagnosis_icd9' => $icd9Data,
                'tindakan' => $tindakanData,
                'resep_obat' => $obatData,
            ];
            $historyPayload['plan_detail'] = [
                'expertise' => $validated['expertise'] ?? '',
                'evaluasi' => $validated['evaluasi'] ?? '',
                'rencana' => $validated['plan'] ?? '',
            ];
            $this->savePatientHistory($historyPayload, 'soap_bidan_tambah');

            $encNorawat = base64_encode($validated['no_rawat']);

            return redirect()->route('pelayanan.soap-bidan.index')
                ->with('success', 'SOAP Bidan berhasil disimpan, silakan konfirmasi');
        } catch (\Exception $e) {
            return redirect()
                ->back()
                ->with('error', 'Gagal menyimpan SOAP Bidan: '.$e->getMessage());
        }
    }

    /**
     * Update SOAP bidan data
     */
    public function update(Request $request, string $norawat): RedirectResponse
    {
        try {
            $nomor_register = base64_decode($norawat);

            $validated = $request->validate([
                'nomor_rm' => 'nullable|string',
                'nama' => 'nullable|string',
                'sex' => 'nullable|string',
                'seks' => 'nullable|string',
                'penjamin' => 'nullable|string',
                'tanggal_lahir' => 'nullable|date',
                'umur' => 'nullable|string',
                'sistol' => 'nullable|string',
                'distol' => 'nullable|string',
                'tensi' => 'nullable|string',
                'suhu' => 'nullable|string',
                'nadi' => 'nullable|string',
                'rr' => 'nullable|string',
                'tinggi' => 'nullable|string',
                'berat' => 'nullable|string',
                'spo2' => 'nullable|string',
                'lingkar_perut' => 'nullable|string',
                'nilai_bmi' => 'nullable|string',
                'status_bmi' => 'nullable|string',
                'jenis_alergi' => 'nullable|string',
                'alergi' => 'nullable|string',
                'eye' => 'nullable|string',
                'verbal' => 'nullable|string',
                'motorik' => 'nullable|string',
                'htt' => 'nullable|string',
                'anamnesa' => 'nullable|string',
                'assesmen' => 'nullable|string',
                'expertise' => 'nullable|string',
                'evaluasi' => 'nullable|string',
                'plan' => 'nullable|string',
                'diet_list' => 'nullable|array',
                'diet_list.*.jenis_diet' => 'nullable|string',
                'diet_list.*.jenis_diet_makanan' => 'nullable|string',
                'diet_list.*.jenis_diet_makanan_tidak' => 'nullable|string',
                'tableData' => 'nullable|string',
                'status_apotek' => 'nullable|integer',
                'obat' => 'nullable|array',
                'resep_data' => 'nullable|string',
                'icd10_code' => 'nullable|array',
                'icd10_name' => 'nullable|array',
                'icd10_priority' => 'nullable|array',
                'icd9_code' => 'nullable|array',
                'icd9_name' => 'nullable|array',
                'tindakan_kode' => 'nullable|array',
                'tindakan_nama' => 'nullable|array',
                'tindakan_kategori' => 'nullable|array',
                'tindakan_pelaksana' => 'nullable|array',
                'tindakan_harga' => 'nullable|array',
            ]);

            // Extract diet data
            $dietList = $validated['diet_list'] ?? [];

            // Extract obat data
            $obatData = $validated['obat'] ?? [];
            if (empty($obatData) && ! empty($validated['resep_data'])) {
                $decoded = json_decode($validated['resep_data'], true);
                if (is_array($decoded)) {
                    $obatData = $decoded;
                }
            }

            // Set status_apotek based on resep presence on update
            $validated['status_apotek'] = empty($obatData) ? 1 : 0;

            // Extract ICD data
            $icd10Data = [];
            if (! empty($validated['icd10_code']) && is_array($validated['icd10_code'])) {
                foreach ($validated['icd10_code'] as $index => $code) {
                    $icd10Data[] = [
                        'code' => $code,
                        'name' => $validated['icd10_name'][$index] ?? '',
                        'priority' => $validated['icd10_priority'][$index] ?? '',
                    ];
                }
            }

            $icd9Data = [];
            if (! empty($validated['icd9_code']) && is_array($validated['icd9_code'])) {
                foreach ($validated['icd9_code'] as $index => $code) {
                    $icd9Data[] = [
                        'code' => $code,
                        'name' => $validated['icd9_name'][$index] ?? '',
                        'priority' => $validated['icd9_priority'][$index] ?? '',
                    ];
                }
            }

            // Extract tindakan data
            $tindakanData = [];
            if (! empty($validated['tindakan_nama']) && is_array($validated['tindakan_nama'])) {
                // Frontend sends tindakan data as separate arrays that need to be grouped by index
                // Each tindakan has kode, nama, kategori, pelaksana, and harga at the same index
                $count = count($validated['tindakan_nama']);
                for ($i = 0; $i < $count; $i++) {
                    $tindakanData[] = [
                        'kode' => $validated['tindakan_kode'][$i] ?? '',
                        'nama' => $validated['tindakan_nama'][$i] ?? '',
                        'kategori' => $validated['tindakan_kategori'][$i] ?? '',
                        'pelaksana' => $validated['tindakan_pelaksana'][$i] ?? '',
                        'harga' => $validated['tindakan_harga'][$i] ?? '0',
                    ];
                }
            }

            // Convert sex to seks if needed
            if (isset($validated['sex']) && ! isset($validated['seks'])) {
                $validated['seks'] = $validated['sex'];
                unset($validated['sex']);
            }

            // Remove diet, obat, ICD, and tindakan fields from main validated data
            unset($validated['diet_list'], $validated['obat'], $validated['resep_data']);
            unset($validated['icd10_code'], $validated['icd10_name'], $validated['icd10_priority']);
            unset($validated['icd9_code'], $validated['icd9_name'], $validated['icd9_priority']);
            unset($validated['tindakan_kode'], $validated['tindakan_nama'], $validated['tindakan_kategori'], $validated['tindakan_pelaksana'], $validated['tindakan_harga']);

            // If tensi empty but sistol/distol present, compose it
            if ((empty($validated['tensi']) || $validated['tensi'] === null)
                && ! empty($validated['sistol']) && ! empty($validated['distol'])
            ) {
                $validated['tensi'] = $validated['sistol'].'/'.$validated['distol'];
            }

            // Normalisasi tableData jika datang sebagai string JSON (fallback)
            if (! empty($validated['tableData']) && is_string($validated['tableData'])) {
                $decoded = json_decode($validated['tableData'], true);
                $validated['tableData'] = is_array($decoded) ? $decoded : [];
            }

            // Ensure status_apotek set per resep presence
            // Ensure status_apotek set per resep presence
            $soapDokter = Pelayanan_Soap_Bidan::where('no_rawat', $nomor_register)->first();
            if (! $soapDokter) {
                return redirect()
                    ->route('pelayanan.soap-bidan.index')
                    ->with('error', 'Data SOAP Bidan tidak ditemukan');
            }

            $soapDokter->update($validated);

            // Save diet records to Pelayanan_Soap_Dokter_Diet table
            $this->saveDietData($dietList, array_merge($validated, ['no_rawat' => $nomor_register]));

            // Save ICD data to pelayanan_soap_dokter_icds table (upsert) - combined ICD10 and ICD9 in single row
            if (! empty($icd10Data) || ! empty($icd9Data)) {
                // Get the first ICD10 and ICD9 data to combine in one row
                $icd10 = ! empty($icd10Data) ? $icd10Data[0] : null;
                $icd9 = ! empty($icd9Data) ? $icd9Data[0] : null;

                // Save combined ICD data in single row
                Pelayanan_Soap_Bidan_Icd::updateOrCreate([
                    'no_rawat' => $nomor_register,
                ], [
                    'nomor_rm' => $validated['nomor_rm'] ?? $soapDokter->nomor_rm,
                    'nama' => $validated['nama'] ?? $soapDokter->nama,
                    'seks' => $validated['seks'] ?? $soapDokter->seks,
                    'penjamin' => $validated['penjamin'] ?? $soapDokter->penjamin,
                    'tanggal_lahir' => $validated['tanggal_lahir'] ?? $soapDokter->tanggal_lahir,
                    'kode_icd10' => $icd10['code'] ?? null,
                    'nama_icd10' => $icd10['name'] ?? null,
                    'priority_icd10' => $icd10['priority'] ?? null,
                    'kode_icd9' => $icd9['code'] ?? null,
                    'nama_icd9' => $icd9['name'] ?? null,
                ]);
            }

            // Save tindakan data to pelayanan_soap_dokter_tindakans table (upsert)
            if (! empty($tindakanData)) {
                // Snapshot pasien untuk data demografi + konteks penetapan SK.
                $pelayanan = Pelayanan::with(['pasien', 'pendaftaran.penjamin'])
                    ->where('nomor_register', $nomor_register)
                    ->first();

                // Save tindakan data
                foreach ($tindakanData as $tindakan) {
                    // Handle multiple pelaksana if needed
                    $jenisPelaksana = is_array($tindakan['pelaksana']) ? implode(', ', $tindakan['pelaksana']) : $tindakan['pelaksana'];

                    // Jejak kepatuhan harga reguler (#16).
                    $jejak = app(PenarikTarif::class)->jejakBarisSoap(
                        (string) $tindakan['kode'],
                        $tindakan['harga'] !== null ? (float) $tindakan['harga'] : null,
                        $pelayanan?->pendaftaran?->penjamin?->id,
                    );

                    Pelayanan_Soap_Bidan_Tindakan::updateOrCreate([
                        'no_rawat' => $nomor_register,
                        'kode_tindakan' => $tindakan['kode'],
                    ], [
                        'nomor_rm' => $validated['nomor_rm'] ?? $soapDokter->nomor_rm,
                        'nama' => $validated['nama'] ?? $soapDokter->nama,
                        'seks' => $validated['seks'] ?? $soapDokter->seks,
                        'penjamin' => $validated['penjamin'] ?? $soapDokter->penjamin,
                        'tanggal_lahir' => $validated['tanggal_lahir'] ?? $soapDokter->tanggal_lahir,
                        'jenis_tindakan' => $tindakan['nama'],
                        'kategori_tindakan' => $tindakan['kategori'],
                        'jenis_pelaksana' => $jenisPelaksana,
                        'harga' => $tindakan['harga'],
                        'sumber_tarif' => $jejak['sumber_tarif'],
                        'nomor_sk' => $jejak['nomor_sk'],
                        'tanggal_sk' => $jejak['tanggal_sk'],
                        'status_kasir' => '0', // Default status
                    ]);
                }
            }

            // Update obat data - sync (delete by no_rawat then insert all)
            Pelayanan_Soap_Bidan_Obat::where('no_rawat', $nomor_register)->delete();
            if (! empty($obatData)) {
                $rows = [];
                foreach ($obatData as $obat) {
                    if (empty($obat['nama_obat'])) {
                        continue;
                    }
                    $rows[] = [
                        'no_rawat' => $nomor_register,
                        'nomor_rm' => $pelayanan->nomor_rm ?? '',
                        'nama' => optional($pelayanan->pasien)->nama ?? '',
                        'seks' => optional($pelayanan->pasien)->seks ?? '',
                        'penjamin' => optional(optional($pelayanan->pendaftaran)->penjamin)->nama ?? '',
                        'tanggal_lahir' => optional($pelayanan->pasien)->tanggal_lahir ?? '',
                        'penanda' => $obat['penanda'] ?? '',
                        'nama_obat' => $obat['nama_obat'] ?? '',
                        'instruksi' => $obat['instruksi'] ?? '',
                        'signa' => $obat['signa'] ?? '',
                        'satuan_gudang' => $obat['satuan_gudang'] ?? '',
                        'penggunaan' => $obat['penggunaan'] ?? '',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
                if (! empty($rows)) {
                    Pelayanan_Soap_Bidan_Obat::insert($rows);
                }
            }

            // Saat update, pastikan status bidan minimal berjalan (1)
            app(PelayananStatusService::class)->tandaiBidanBerjalan($nomor_register);
            // Tandai bidan selesai tahap pemeriksaan (2)
            app(PelayananStatusService::class)->tandaiBidanSelesai($nomor_register);

            // Save to patient history with enriched assessment/plan context
            $historyPayload = $validated;
            // Pastikan no_rawat terisi untuk enrichment metadata
            $historyPayload['no_rawat'] = $nomor_register;
            $historyPayload['assessment'] = [
                'diagnosis_icd10' => $icd10Data,
                'diagnosis_icd9' => $icd9Data,
                'tindakan' => $tindakanData,
                'resep_obat' => $obatData,
            ];
            $historyPayload['plan_detail'] = [
                'expertise' => $validated['expertise'] ?? '',
                'evaluasi' => $validated['evaluasi'] ?? '',
                'rencana' => $validated['plan'] ?? '',
            ];
            $this->savePatientHistory($historyPayload, 'soap_bidan_edit');

            return redirect()
                ->route('pelayanan.soap-bidan.index')
                ->with('success', 'SOAP Bidan berhasil diperbarui');
        } catch (\Exception $e) {
            return redirect()
                ->back()
                ->with('error', 'Gagal memperbarui SOAP Bidan: '.$e->getMessage());
        }
    }

    /**
     * Mark patient as finished (selesai)
     */
    public function selesaiPasien(Request $request, $norawat): JsonResponse
    {
        try {
            $nomor_register = base64_decode($norawat, true);
            if ($nomor_register === false || $nomor_register === '') {
                return response()->json([
                    'success' => false,
                    'message' => 'Parameter tidak valid',
                ], 400);
            }

            $pelayanan = Pelayanan::where('nomor_register', $nomor_register)->first();

            if (! $pelayanan) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data pelayanan tidak ditemukan',
                ], 404);
            }

            $pendaftaran = Pendaftaran::with('status')
                ->where('nomor_register', $nomor_register)
                ->first();

            if (! $pendaftaran) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data pendaftaran tidak ditemukan',
                ], 404);
            }

            // Update atau buat status pendaftaran menjadi 3 (selesai) dan tandai bidan complete (3)
            // Update atau buat status pendaftaran menjadi 3 (selesai) dan tandai bidan complete (3)
            // FIX: $pendaftaran->status return string column value because collision with relation name.
            // Use direct query instead.
            $pendaftaranStatus = Pendaftaran_status::where('register_id', $pendaftaran->id)->first();

            if ($pendaftaranStatus) {
                $pendaftaranStatus->update(['status_pendaftaran' => 4]);
            } else {
                Pendaftaran_status::create([
                    'register_id' => $pendaftaran->id,
                    'nomor_rm' => $pendaftaran->nomor_rm,
                    'pasien_id' => $pendaftaran->pasien_id,
                    'nomor_register' => $pendaftaran->nomor_register,
                    'tanggal_kujungan' => $pendaftaran->tanggal_kujungan,
                    'status_panggil' => 0,
                    'status_pendaftaran' => 3,
                    'Status_aplikasi' => null,
                ]);
            }

            // Bidan selesai layanan penuh: set 4 (pelayanan selesai penuh)
            app(PelayananStatusService::class)->tandaiBidanSelesaiPenuh($nomor_register);

            $pelayanan->loadMissing(['pasien', 'pendaftaran.poli', 'pendaftaran.penjamin']);
            Log::info('Bidan SelesaiPasien: Checking BPJS', ['nama_penjamin' => optional($pelayanan->pendaftaran->penjamin)->nama]);
            if ($pelayanan->pendaftaran->penjamin && str_contains(strtoupper($pelayanan->pendaftaran->penjamin->nama), 'BPJS')) {
                Log::info('Bidan SelesaiPasien: Bridging triggered');
                // Status 3 = Selesai dilayani
                $this->kirimStatusBpjsAntrean($pelayanan, 3);
            }

            return response()->json([
                'success' => true,
                'message' => 'Pasien berhasil diselesaikan',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menyelesaikan pasien: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Mark doctor as present/started (hadir/berjalan)
     */
    public function hadirDokter(Request $request, $norawat): JsonResponse
    {
        try {
            $nomor_register = base64_decode($norawat, true);
            if ($nomor_register === false || $nomor_register === '') {
                return response()->json([
                    'success' => false,
                    'message' => 'Parameter tidak valid',
                ], 400);
            }

            $pelayanan = Pelayanan::where('nomor_register', $nomor_register)->first();
            if (! $pelayanan) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data pelayanan tidak ditemukan',
                ], 404);
            }

            // Tandai bidan mulai memeriksa dan set timestamp panggil bidan
            app(PelayananStatusService::class)->tandaiBidanBerjalan($nomor_register);
            app(PelayananStatusService::class)->setWaktuPanggilBidan($nomor_register);

            return response()->json([
                'success' => true,
                'message' => 'Pasien dipanggil untuk pemeriksaan bidan',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memanggil pasien: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Edit SOAP bidan data for a specific patient
     */
    public function edit(Request $request, string $norawat): InertiaResponse
    {
        return $this->show($request, $norawat);
    }

    /**
     * Halaman konfirmasi setelah ada permintaan (radiologi/lab) - status 3
     */
    public function konfirmasi(Request $request, string $norawat): InertiaResponse
    {
        $nomor_register = base64_decode($norawat, true);
        $pelayanan = Pelayanan::with(['dokter.namauser', 'pendaftaran.penjamin'])
            ->where('nomor_register', $nomor_register)
            ->first();

        $patientData = [
            'nomor_rm' => $pelayanan->nomor_rm ?? '',
            'nama' => optional($pelayanan->pasien)->nama ?? '',
            'nomor_register' => $pelayanan->nomor_register ?? '',
            'jenis_kelamin' => optional($pelayanan->pasien)->seks ?? '',
            'penjamin' => optional(optional($pelayanan->pendaftaran)->penjamin)->nama ?? '',
            'tanggal_lahir' => optional($pelayanan->pasien)->tanggal_lahir ?? '',
            'umur' => '',
        ];

        return Inertia::render('module/pelayanan/soap-bidan/konfirmasi', [
            'pelayanan' => $patientData,
            'norawat' => $norawat,
        ]);
    }

    /**
     * Simpan konfirmasi SOAP dengan file upload
     */
    public function storeKonfirmasi(Request $request, string $norawat): JsonResponse
    {
        try {
            $nomor_register = base64_decode($norawat, true);
            if ($nomor_register === false || $nomor_register === '') {
                return response()->json([
                    'success' => false,
                    'message' => 'Parameter tidak valid',
                ], 400);
            }

            $validated = $request->validate([
                'nomor_rm' => 'required|string',
                'nama' => 'required|string',
                'seks' => 'nullable|string',
                'penjamin' => 'nullable|string',
                'tanggal_lahir' => 'nullable|string',
                'umur' => 'nullable|string',
                'keterangan' => 'nullable|string',
                'files' => 'nullable|array',
                'files.*.file' => 'required|file|max:10240', // 10MB max per file
                'files.*.description' => 'nullable|string|max:500',
            ]);

            // Buat atau update konfirmasi
            $konfirmasi = Pelayanan_Soap_Konfirmasi::updateOrCreate(
                ['no_rawat' => $nomor_register],
                [
                    'nomor_rm' => $validated['nomor_rm'],
                    'nama' => $validated['nama'],
                    'seks' => $validated['seks'],
                    'penjamin' => $validated['penjamin'],
                    'tanggal_lahir' => $validated['tanggal_lahir'],
                    'umur' => $validated['umur'],
                    'keterangan' => $validated['keterangan'],
                ]
            );

            // Simpan file upload jika ada
            if (! empty($validated['files'])) {
                foreach ($validated['files'] as $fileData) {
                    $file = $fileData['file'];
                    $description = $fileData['description'] ?? '';

                    // Simpan file ke storage
                    $storedPath = Pelayanan_Soap_Konfirmasi_File::storeUploaded($file);

                    // Simpan metadata file ke database
                    Pelayanan_Soap_Konfirmasi_File::create([
                        'konfirmasi_id' => $konfirmasi->id,
                        'original_name' => $file->getClientOriginalName(),
                        'stored_path' => $storedPath,
                        'mime_type' => $file->getClientMimeType(),
                        'size_kb' => (int) round($file->getSize() / 1024),
                        'description' => $description,
                    ]);
                }
            }

            // Tandai bidan selesai penuh (Status 4)
            app(PelayananStatusService::class)->tandaiBidanSelesaiPenuh($nomor_register);

            return response()->json([
                'success' => true,
                'message' => 'Konfirmasi berhasil disimpan',
                'data' => $konfirmasi->load('files'),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan konfirmasi: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Ambil daftar file konfirmasi untuk preview
     */
    public function getFiles(Request $request, string $norawat): JsonResponse
    {
        try {
            $nomor_register = base64_decode($norawat, true);
            if ($nomor_register === false || $nomor_register === '') {
                return response()->json([
                    'success' => false,
                    'message' => 'Parameter tidak valid',
                ], 400);
            }

            $konfirmasi = Pelayanan_Soap_Konfirmasi::with('files')
                ->where('no_rawat', $nomor_register)
                ->first();

            if (! $konfirmasi) {
                return response()->json([
                    'success' => true,
                    'data' => [],
                ]);
            }

            return response()->json([
                'success' => true,
                'data' => $konfirmasi->files->map(function ($file) {
                    return [
                        'id' => $file->id,
                        'original_name' => $file->original_name,
                        'url' => $file->url,
                        'mime_type' => $file->mime_type,
                        'size_kb' => $file->size_kb,
                        'description' => $file->description,
                        'created_at' => $file->created_at->format('d/m/Y H:i'),
                    ];
                }),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil data file: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Handle bidan hadir (panggil pasien)
     */
    use AtomicLock;

    public function hadirBidan(string $norawat): JsonResponse
    {
        return $this->runAtomic('hadir-bidan:'.$norawat.':'.auth()->id(), function () use ($norawat) {
            try {
                $nomor_register = base64_decode($norawat, true);
                if ($nomor_register === false || $nomor_register === '') {
                    return response()->json([
                        'success' => false,
                        'message' => 'Parameter tidak valid',
                    ], 400);
                }

                // Ensure Pelayanan record exists (since Bidan skips Perawat who usually creates it)
                $pendaftaran = Pendaftaran::where('nomor_register', $nomor_register)->first();
                if ($pendaftaran) {
                    // Determine kunjungan status (Baru/Lama)
                    $kunjungan = 'Lama';
                    $prevVisit = Pelayanan::where('nomor_rm', $pendaftaran->nomor_rm)
                        ->where('nomor_register', '!=', $nomor_register)
                        ->exists();
                    if (! $prevVisit) {
                        $kunjungan = 'Baru';
                    }

                    Pelayanan::firstOrCreate(
                        ['nomor_register' => $nomor_register],
                        [
                            'nomor_rm' => $pendaftaran->nomor_rm,
                            'pasien_id' => $pendaftaran->pasien_id,
                            'tanggal_kujungan' => $pendaftaran->tanggal_kujungan,
                            'poli_id' => $pendaftaran->poli_id,
                            'dokter_id' => $pendaftaran->dokter_id,
                            'kunjungan' => $kunjungan,
                            'status' => '1',
                        ]
                    );
                }

                $pelayananStatusService = new PelayananStatusService;
                $pelayananStatusService->setBidanHadir($nomor_register);

                // Bridging BPJS Antrean: status 2 (sedang dilayani bidan) hanya jika penjamin BPJS
                // Load relasi pendaftaran.penjamin untuk cek BPJS
                $pendaftaran->load('penjamin');
                if ($pendaftaran->penjamin && str_contains(strtoupper($pendaftaran->penjamin->nama), 'BPJS')) {
                    Log::info('Bidan Hadir: Bridging status 2 triggered', ['nomor_register' => $nomor_register]);

                    $pelayanan = Pelayanan::where('nomor_register', $nomor_register)->first();
                    if ($pelayanan && $pelayanan->pendaftaran) {
                        date_default_timezone_set('UTC');
                        $Timestamp = strval(time() - strtotime('1970-01-01 00:00:00'));
                        $newTimestamp = $Timestamp * 1000;

                        // Ambil jadwal dokter sesuai hari ini (fallback: jadwal pertama)
                        $dayMap = [
                            1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu',
                        ];
                        $todayName = $dayMap[Carbon::now()->dayOfWeekIso] ?? null;
                        // Asumsi bidan juga punya jadwal di tabel dokter_jadwals relasi ke dokter_id
                        $jadwal = null;
                        if ($pelayanan->dokter) {
                            $jadwal = $pelayanan->dokter
                                ->jadwal()
                                ->when($todayName, function ($q) use ($todayName) {
                                    $q->where('hari', $todayName)->where('aktif', 1)->orderBy('jam_mulai');
                                })
                                ->first();
                            if (! $jadwal) {
                                $jadwal = $pelayanan->dokter->jadwal()->orderBy('jam_mulai')->first();
                            }
                        }

                        $databpjsws = [
                            'nomorkartu' => $pelayanan->pasien->no_bpjs ?? '',
                            'nik' => $pelayanan->pasien->nik ?? '',
                            'nohp' => $pelayanan->pasien->telepon ?? '', // Map telepon to nohp
                            'kodepoli' => $pelayanan->pendaftaran->poli->kode ?? '',
                            'namapoli' => $pelayanan->pendaftaran->poli->nama ?? '',
                            'norm' => $pelayanan->pasien->no_rm ?? '',
                            'tanggalperiksa' => Carbon::parse($pelayanan->pendaftaran->tanggal_kujungan)->format('Y-m-d'),
                            'kodedokter' => $pelayanan->dokter->kode ?? '',
                            'namadokter' => $pelayanan->dokter->nama ?? '',
                            'jampraktek' => optional($jadwal)->jam_mulai
                                ? Carbon::parse($jadwal->jam_mulai)->format('H:i').'-'.Carbon::parse($jadwal->jam_selesai)->format('H:i')
                                : '',
                            'nomorantrean' => $pelayanan->pendaftaran->antrian,
                            'angkaantrean' => preg_match('/\d+/', $pelayanan->pendaftaran->antrian, $m) ? $m[0] : 0,
                            'minto' => 0,
                            'minsfrom' => 0,
                            'tglawal' => Carbon::parse($pelayanan->pendaftaran->tanggal_kujungan)->format('Y-m-d H:i:s'),
                            'taskid' => 4, // 4 = mulai waktu layan poli
                            'waktu' => $newTimestamp,
                        ];
                        // Kirim ke WS BPJS (method bridging yang ada)
                        // $this->bridging->updateWaktuAntrean($databpjsws); // Contoh jika ada trait bridging
                    }
                }

                return response()->json([
                    'success' => true,
                    'message' => 'Status bidan berhasil diupdate',
                ]);
            } catch (\Exception $e) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal update status: '.$e->getMessage(),
                ], 500);
            }
        });
    }

    /**
     * Handle bidan selesai (setengah selesai - butuh konfirmasi)
     */
    public function setengahSelesaiPasien(string $norawat): JsonResponse
    {
        try {
            $nomor_register = base64_decode($norawat, true);
            if ($nomor_register === false || $nomor_register === '') {
                return response()->json([
                    'success' => false,
                    'message' => 'Parameter tidak valid',
                ], 400);
            }

            $pelayananStatusService = new PelayananStatusService;
            $pelayananStatusService->tandaiBidanPelayananSelesai($nomor_register);

            return response()->json([
                'success' => true,
                'message' => 'Pasien ditandai setengah selesai (butuh konfirmasi)',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menandai pasien setengah selesai: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Helper untuk mengirim update status antrean ke BPJS
     */
    /**
     * Helper untuk mengirim update status antrean ke BPJS
     * Logic disamakan dengan Dokter Controller (kirimStatusBpjsAntrean)
     */
    private function kirimStatusBpjsAntrean($pelayanan, $status)
    {
        try {
            // 1. Update Antrean JKN (WsPcare)
            // (Tetap dipertahankan agar status antrean di Mobile JKN terupdate)
            date_default_timezone_set('UTC');
            $Timestamp = strval(time() - strtotime('1970-01-01 00:00:00'));
            $newTimestamp = $Timestamp * 1000;

            $databpjsws = [
                'kodepoli' => $pelayanan->pendaftaran->poli->kode ?? '',
                'kodedokter' => $pelayanan->dokter->kode ?? '',
                'nomorkartu' => $pelayanan->pasien->no_bpjs ?? '',
                'tanggalperiksa' => Carbon::parse($pelayanan->pendaftaran->tanggal_kujungan)->format('Y-m-d'),
                'status' => $status,
                'waktu' => $newTimestamp,
                'nomorantrean' => $pelayanan->pendaftaran->antrian ?? '',
                'angkaantrean' => ($pelayanan->pendaftaran->antrian && preg_match('/\d+/', $pelayanan->pendaftaran->antrian, $m)) ? $m[0] : null,
                'keterangan' => '',
            ];

            Log::info('Bidan BPJS: sending update_antrian', $databpjsws);
            $this->WsPcareController->update_antrian($databpjsws);

            // 2. Add Rujukan / Kunjungan Pcare (add_rujukan)
            // Logic gathering data disamakan dengan Dokter Controller
            if ($status === 3) {
                // Ambil SOAP Bidan
                $soap = Pelayanan_Soap_Bidan::where('no_rawat', $pelayanan->nomor_register)->first();
                if (! $soap) {
                    return;
                }

                // Keluhan
                $keluhanText = 'Keluhan tidak tersedia';
                if (! empty($soap->tableData) && is_array($soap->tableData)) {
                    $keluhanList = $soap->tableData['keluhanList'] ?? [];
                    if (is_array($keluhanList) && ! empty($keluhanList)) {
                        $parts = [];
                        foreach ($keluhanList as $entry) {
                            $k = trim((string) ($entry['keluhan'] ?? ''));
                            $d = trim((string) ($entry['durasi'] ?? ''));
                            if ($k !== '' || $d !== '') {
                                $parts[] = strtolower(trim("$k $d"));
                            }
                        }
                        if (! empty($parts)) {
                            $keluhanText = implode(', ', $parts);
                        }
                    }
                }
                if ($keluhanText === 'Keluhan tidak tersedia' && ! empty($soap->anamnesa)) {
                    $keluhanText = strip_tags($soap->anamnesa);
                }

                // Plain text fields
                $anamnesaPlain = trim(preg_replace('/\s+/', ' ', strip_tags((string) ($soap->anamnesa ?? '-'))));
                $terapiNonObatPlain = trim(preg_replace('/\s+/', ' ', strip_tags((string) ($soap->plan ?? 'Tidak ada terapi non obat'))));
                if (empty($terapiNonObatPlain)) {
                    $terapiNonObatPlain = 'Tidak ada terapi non obat';
                }

                // Diagnosa
                $icds = Pelayanan_Soap_Bidan_Icd::where('no_rawat', $pelayanan->nomor_register)
                    ->pluck('kode_icd10')
                    ->toArray();

                // Gabungkan semua kode ICD menjadi satu string, lalu pisahkan per koma
                $allCodes = implode(',', $icds);
                $diagnosa = array_slice(array_map('trim', explode(',', $allCodes)), 0, 3);

                $dataDiag = [];
                foreach ($diagnosa as $i => $kode) {
                    $dataDiag['kdDiag'.($i + 1)] = $kode;
                }

                if (empty($dataDiag)) {
                    $dataDiag['kdDiag1'] = 'Z00.0'; // Diagnosa default
                }

                // Obat - Robust formatting matches Dokter Controller
                $obats = Pelayanan_Soap_Bidan_Obat::where('no_rawat', $pelayanan->nomor_register)->get();

                $terapiObat = 'tidak ada';
                if ($obats->isNotEmpty()) {
                    $items = $obats->map(function ($o) {
                        $nama = trim((string) $o->nama_obat);
                        $instruksi = trim((string) $o->instruksi);   // contoh: "M.f. pulv"
                        $signa = trim((string) $o->signa);       // contoh: "1x1" → jadikan "1 x 1"
                        if ($signa !== '') {
                            $signa = preg_replace('/\s*/', '', $signa);
                            $signa = preg_replace('/x/i', ' x ', $signa, 1);
                        }
                        $qty = ($o->jumlah_diberikan === null || $o->jumlah_diberikan === '') ? '1' : trim((string) $o->jumlah_diberikan);
                        $unit = trim((string) ($o->satuan_signa ?: $o->satuan_gudang ?: 'pcs'));

                        $lines = [];
                        $lines[] = 'R/ '.$nama;
                        if ($instruksi !== '') {
                            $lines[] = $instruksi;
                        }
                        $lines[] = 'S. '.($signa !== '' ? ($signa.' x ') : '').$qty.' '.strtolower($unit);

                        return implode("\n", $lines);
                    });

                    // Pisahkan resep antar item dengan satu baris kosong
                    $terapiObat = $items->implode("\n\n");
                }

                $tglDaftar = Carbon::parse($pelayanan->pendaftaran->tanggal_kunjungan)->format('d-m-Y');

                $payload = array_merge([
                    'noKunjungan' => null,
                    'noKartu' => $pelayanan->pasien->no_bpjs ?? '',
                    'tglDaftar' => $tglDaftar,
                    'kdPoli' => $pelayanan->pendaftaran->poli->kode ?? '',
                    'keluhan' => $keluhanText,
                    'kdSadar' => '01',
                    'sistole' => (int) ($soap->sistol ?? 0),
                    'diastole' => (int) ($soap->distol ?? 0),
                    'beratBadan' => (int) ($soap->berat ?? 0),
                    'tinggiBadan' => (int) ($soap->tinggi ?? 0),
                    'respRate' => (int) ($soap->rr ?? 0),
                    'heartRate' => (int) ($soap->nadi ?? 0),
                    'lingkarPerut' => (int) ($soap->lingkar_perut ?? 0),
                    'kdStatusPulang' => '3',
                    'tglPulang' => $tglDaftar,
                    'kdDokter' => $pelayanan->dokter->kode ?? '',
                    'kdPoliRujukInternal' => null,
                    'rujukLanjut' => null,
                    'kdTacc' => 0,
                    'alasanTacc' => null,
                    'anamnesa' => $anamnesaPlain,
                    'alergiMakan' => '00',
                    'alergiUdara' => '00',
                    'alergiObat' => '00',
                    'kdPrognosa' => '01',
                    'terapiNonObat' => $terapiNonObatPlain,
                    'terapiObat' => $terapiObat,
                    'bmhp' => '',
                    'suhu' => $soap->suhu ?? '0',
                ], $dataDiag);

                Log::info('Bidan BPJS: add_rujukan request', ['payload' => $payload]);
                $this->PcareController->add_rujukan($payload);
            }

        } catch (\Exception $e) {
            Log::warning('Bidan BPJS Update: failed', ['error' => $e->getMessage()]);
        }
    }
}
