<?php

namespace App\Http\Controllers\Module\Pelayanan;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Module\Integrasi\BPJS\Pcare_Controller;
use App\Http\Controllers\Module\Integrasi\BPJS\Ws_Pcare_Controller;
use App\Models\Module\Pasien\Pasien_History;
use App\Models\Module\Pelayanan\Gcs\Gcs_Eye;
use App\Models\Module\Pelayanan\Gcs\Gcs_Kesadaran;
use App\Models\Module\Pelayanan\Gcs\Gcs_Motorik;
use App\Models\Module\Pelayanan\Gcs\Gcs_Verbal;
use App\Models\Module\Pelayanan\Pelayanan;
use App\Models\Module\Pelayanan\Pelayanan_Permintaan;
use App\Models\Module\Pelayanan\Pelayanan_Rujukan;
use App\Models\Module\Pelayanan\Pelayanan_So_Perawat;
use App\Models\Module\Pelayanan\Pelayanan_Soap_Dokter;
use App\Models\Module\Pelayanan\Pelayanan_Soap_Dokter_Icd;
use App\Models\Module\Pelayanan\Pelayanan_Soap_Dokter_Obat;
use App\Models\Module\Pelayanan\Pelayanan_Soap_Dokter_Tindakan;
use App\Models\Module\Pelayanan\Pelayanan_status;
use App\Services\PelayananStatusService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class Pelayanan_So_Perawat_Controller extends Controller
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
    private function savePatientHistory($data, $type = 'so_perawat')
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

            // Enrich with perawat and clinic names for CPPT
            try {
                $noRawatForLookup = $historyData['history']['no_rawat'] ?? '';
                if (! empty($noRawatForLookup)) {
                    $pelayananForMeta = \App\Models\Module\Pelayanan\Pelayanan::with(['dokter.namauser'])
                        ->where('nomor_register', $noRawatForLookup)
                        ->first();
                    if ($pelayananForMeta) {
                        // For perawat entries, use current logged-in user's name as perawat_name
                        $perawatName = optional(Auth::user())->name;
                        $klinikName = optional(\App\Models\Settings\Web_Setting::first())->nama;
                        // Ensure we don't keep dokter_name for perawat history
                        unset($historyData['history']['dokter_name']);
                        unset($historyData['history']['data']['dokter_name']);
                        if (! empty($perawatName)) {
                            $historyData['history']['perawat_name'] = $perawatName;
                            $historyData['history']['data']['perawat_name'] = $perawatName;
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
     * Display a listing of pelayanan data for perawat with pagination
     */
    public function index(Request $request): InertiaResponse
    {
        try {
            $today = Carbon::today();
            $search = $request->input('search', '');
            $perPage = $request->input('per_page', 25);

            // Build query
            $query = Pelayanan::with(['pasien', 'poli', 'dokter.namauser', 'pendaftaran.penjamin'])
                ->whereDate('tanggal_kujungan', '=', $today)
                ->orderBy('created_at', 'desc');

            // Apply search filter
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
            $pelayananPaginated = $query->paginate($perPage);

            // Bulk-load so_perawat & status to avoid N+1 queries
            $nomorRegisters = $pelayananPaginated->getCollection()->pluck('nomor_register')->all();
            $soPerawatMap = Pelayanan_So_Perawat::whereIn('no_rawat', $nomorRegisters)
                ->get()->keyBy('no_rawat');
            $statusMap = Pelayanan_status::whereIn('nomor_register', $nomorRegisters)
                ->get()->keyBy('nomor_register');

            // Map the data with status information
            $mappedData = $pelayananPaginated->getCollection()->map(function ($pelayanan) use ($soPerawatMap, $statusMap) {
                $soPerawat = $soPerawatMap[$pelayanan->nomor_register] ?? null;
                $ps = $statusMap[$pelayanan->nomor_register] ?? null;
                $statusDaftar = (int)($ps->status_daftar ?? 0);
                $statusPerawat = (int)($ps->status_perawat ?? 0);
                $statusDokter = (int)($ps->status_dokter ?? 0);

                // Determine tindakan button based on status
                $tindakanButton = 'panggil'; // default
                if ($statusPerawat === 0) {
                    $tindakanButton = 'panggil';
                } elseif ($statusPerawat === 1) {
                    $tindakanButton = 'soap';
                } elseif ($statusPerawat === 2) {
                    $tindakanButton = $soPerawat ? 'edit' : 'soap';
                } elseif ($statusPerawat === 3) {
                    $tindakanButton = 'Complete';
                }

                return [
                    'id' => $pelayanan->id,
                    'nomor_rm' => $pelayanan->nomor_rm,
                    'nomor_register' => $pelayanan->nomor_register,
                    'tanggal_kujungan' => $pelayanan->tanggal_kujungan,
                    'poli_id' => $pelayanan->poli_id,
                    'dokter_id' => $pelayanan->dokter_id,
                    'tindakan_button' => $tindakanButton,
                    'status_daftar' => $statusDaftar,
                    'status_perawat' => $statusPerawat,
                    'status_dokter' => $statusDokter,
                    'pasien' => $pelayanan->pasien,
                    'poli' => $pelayanan->poli,
                    'dokter' => $pelayanan->dokter,
                    'pendaftaran' => $pelayanan->pendaftaran,
                ];
            });

            // Build paginated response
            $paginatedData = [
                'data' => $mappedData->values(),
                'current_page' => $pelayananPaginated->currentPage(),
                'last_page' => $pelayananPaginated->lastPage(),
                'per_page' => $pelayananPaginated->perPage(),
                'total' => $pelayananPaginated->total(),
            ];

            return Inertia::render('module/pelayanan/so-perawat/index', [
                'pelayananData' => $paginatedData,
                // compatibility for pages expecting flat array
                'pelayanans' => $paginatedData['data'],
                'filters' => [
                    'search' => $search,
                    'per_page' => $perPage,
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Gagal memuat data SO Perawat: '.$e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);

            return Inertia::render('module/pelayanan/so-perawat/index', [
                'pelayananData' => [
                    'data' => [],
                    'current_page' => 1,
                    'last_page' => 1,
                    'per_page' => 25,
                    'total' => 0,
                ],
                'pelayanans' => [],
                'filters' => [
                    'search' => '',
                    'per_page' => 25,
                ],
                'flash' => ['error' => 'Gagal memuat data: '.$e->getMessage()],
            ]);
        }
    }

    use \App\Traits\AtomicLock;

    /**
     * Mark patient as present (hadir)
     */
    public function hadirPasien(Request $request, $norawat): JsonResponse
    {
        return $this->runAtomic('hadir-perawat:'.$norawat.':'.auth()->id(), function () use ($request, $norawat) {
            try {
                $nomor_register = base64_decode($norawat);

                $pelayanan = Pelayanan::with(['pasien', 'pendaftaran.penjamin'])->where('nomor_register', $nomor_register)->first();

                if (! $pelayanan) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Data pelayanan tidak ditemukan',
                    ], 404);
                }

                if ($pelayanan->pendaftaran->penjamin && str_contains(strtoupper($pelayanan->pendaftaran->penjamin->nama), 'BPJS')) {

                    // Ambil jadwal dokter sesuai hari ini (fallback: jadwal pertama)
                    $dayMap = [
                        1 => 'Senin',
                        2 => 'Selasa',
                        3 => 'Rabu',
                        4 => 'Kamis',
                        5 => 'Jumat',
                        6 => 'Sabtu',
                        7 => 'Minggu',
                    ];
                    $todayName = $dayMap[Carbon::now()->dayOfWeekIso] ?? null;
                    $jadwal = $pelayanan->dokter
                        ->jadwal()
                        ->when($todayName, function ($q) use ($todayName) {
                            $q->where('hari', $todayName)->where('aktif', 1)->orderBy('jam_mulai');
                        })
                        ->first();
                    if (! $jadwal) {
                        $jadwal = $pelayanan->dokter->jadwal()->orderBy('jam_mulai')->first();
                    }

                    $databpjs = [
                        'nomorkartu' => $pelayanan->pasien->no_bpjs,
                        'nik' => $pelayanan->pasien->nik,
                        'nohp' => $pelayanan->pasien->telepon, // ganti dari nama pasien
                        'kodepoli' => $pelayanan->poli->kode,
                        'namapoli' => $pelayanan->poli->nama,
                        'norm' => $pelayanan->pasien->no_rm,
                        'tanggalperiksa' => Carbon::parse($request->tanggal, 'Asia/Jakarta')->format('Y-m-d'),
                        'kodedokter' => $pelayanan->dokter->kode,
                        'namadokter' => $pelayanan->dokter->nama,
                        'jampraktek' => optional($jadwal)->jam_mulai
                            ? Carbon::parse($jadwal->jam_mulai)->format('H:i').'-'.Carbon::parse($jadwal->jam_selesai)->format('H:i')
                            : null,

                        'nomorantrean' => $pelayanan->pendaftaran->antrian,
                        'angkaantrean' => preg_match('/\d+/', $pelayanan->pendaftaran->antrian, $m) ? $m[0] : null,
                        'keterangan' => '',
                    ];

                    $bpjsResponse = $this->WsPcareController->post_antrian($databpjs);

                    if ($bpjsResponse instanceof \Illuminate\Http\JsonResponse) {
                        $bpjsBody = $bpjsResponse->getData(true);
                        if (($bpjsBody['status'] ?? '') === 'error') {
                            DB::rollBack();

                            return response()->json([
                                'success' => false,
                                'message' => $bpjsBody['message'] ?? 'Permintaan BPJS gagal',
                            ], 400);
                        }
                        $bpjsMessage = $bpjsBody['data'] ?? null;
                    }
                    // Update status: hadir perawat + selesai pendaftaran
                    Pelayanan_status::updateOrCreate(
                        ['nomor_register' => $nomor_register],
                        [
                            'status_daftar' => 3,    // Selesai pendaftaran
                            'status_perawat' => 1,     // Sedang dilayani perawat
                        ]
                    );
                } else {
                    // Update status: hadir perawat + selesai pendaftaran
                    Pelayanan_status::updateOrCreate(
                        ['nomor_register' => $nomor_register],
                        [
                            'status_daftar' => 3,    // Selesai pendaftaran
                            'status_perawat' => 1,     // Sedang dilayani perawat
                        ]
                    );
                }

                return response()->json([
                    'success' => true,
                    'message' => 'Status pasien berhasil diupdate ke hadir perawat',
                ]);
            } catch (\Exception $e) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal memanggil pasien: '.$e->getMessage(),
                ], 500);
            }
        });
    }

    /**
     * Mark patient as not present (tidak hadir)
     */
    public function tidakHadirPasien(Request $request, $norawat): JsonResponse
    {
        try {
            $nomor_register = base64_decode($norawat);

            $pelayanan = Pelayanan::with(['pasien', 'pendaftaran.penjamin'])->where('nomor_register', $nomor_register)->first();

            if (! $pelayanan) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data pelayanan tidak ditemukan',
                ], 404);
            }

            // Update status: tidak hadir perawat
            Pelayanan_status::updateOrCreate(
                ['nomor_register' => $nomor_register],
                ['status_perawat' => 0]
            );

            return response()->json([
                'success' => true,
                'message' => 'Pasien berhasil ditandai tidak hadir untuk pemeriksaan perawat',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menandai pasien tidak hadir: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Batalkan kunjungan pasien: hapus data terkait berdasarkan nomor_register (encoded in $norawat)
     */
    public function batalKunjungan(Request $request, $norawat): JsonResponse
    {
        $nomor_register = base64_decode($norawat);

        try {
            DB::transaction(function () use ($nomor_register) {
                // 2) SOAP Dokter and its children (guard table existence)
                if (Schema::hasTable('pelayanan_soap_dokter_obats')) {
                    Pelayanan_Soap_Dokter_Obat::where('no_rawat', $nomor_register)->delete();
                }
                if (Schema::hasTable('pelayanan_soap_dokter_tindakans')) {
                    Pelayanan_Soap_Dokter_Tindakan::where('no_rawat', $nomor_register)->delete();
                }
                if (Schema::hasTable('pelayanan_soap_dokter_icds')) {
                    Pelayanan_Soap_Dokter_Icd::where('no_rawat', $nomor_register)->delete();
                }
                if (Schema::hasTable('pelayanan_soap_dokters')) {
                    Pelayanan_Soap_Dokter::where('no_rawat', $nomor_register)->delete();
                }

                // 3) Rujukan & Permintaan (guard table existence)
                if (Schema::hasTable('pelayanan_rujukans')) {
                    Pelayanan_Rujukan::where('nomor_register', $nomor_register)->delete();
                }
                if (Schema::hasTable('pelayanan_permintaans')) {
                    // Tabel ini opsional di beberapa instalasi
                    Pelayanan_Permintaan::where('no_rawat', $nomor_register)->delete();
                }

                // 4) SO Perawat
                if (Schema::hasTable('pelayanan__so__perawats') || Schema::hasTable('pelayanan_so_perawats')) {
                    // Coba dua kemungkinan nama tabel berdasarkan konvensi yang ada
                    Pelayanan_So_Perawat::where('no_rawat', $nomor_register)->delete();
                }

                // 5) Status pelayanan: untuk pembatalan, reset field yang tersedia saja
                if (Schema::hasTable('pelayanan_statuses')) {
                    $updates = [];
                    if (Schema::hasColumn('pelayanan_statuses', 'status_daftar')) {
                        $updates['status_daftar'] = 0;
                    }
                    if (Schema::hasColumn('pelayanan_statuses', 'status_perawat')) {
                        $updates['status_perawat'] = 0;
                    }
                    if (Schema::hasColumn('pelayanan_statuses', 'status_dokter')) {
                        $updates['status_dokter'] = 0;
                    }
                    if (Schema::hasColumn('pelayanan_statuses', 'status_bidan')) {
                        $updates['status_bidan'] = 0;
                    }
                    if (! empty($updates)) {
                        $updates['updated_at'] = now();
                        Pelayanan_status::where('nomor_register', $nomor_register)->update($updates);
                    }
                }

                // 6) Hapus data indeks utama agar tidak tampil lagi di dashboard/index
                if (Schema::hasTable('pendaftaran_statuses')) {
                    DB::table('pendaftaran_statuses')->where('nomor_register', $nomor_register)->delete();
                }
                if (Schema::hasTable('pendaftarans')) {
                    DB::table('pendaftarans')->where('nomor_register', $nomor_register)->delete();
                }
                if (Schema::hasTable('pelayanans')) {
                    DB::table('pelayanans')->where('nomor_register', $nomor_register)->delete();
                }
            });

            return response()->json([
                'success' => true,
                'message' => 'Kunjungan berhasil dibatalkan dan data terkait telah dihapus',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal membatalkan kunjungan: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Display the pemeriksaan page for a specific patient (unified create/edit)
     */
    public function show(Request $request, $norawat): InertiaResponse|RedirectResponse
    {
        try {
            $nomor_register = base64_decode($norawat);

            // Get patient data
            $pelayanan = Pelayanan::with(['pasien', 'pendaftaran.penjamin', 'poli'])
                ->where('nomor_register', $nomor_register)
                ->first();

            // Jika poli KIA (kode 'K'), alihkan dari perawat ke bidan - REMOVED for Bidan flow alignment - Code cleaned up

            // Get SO Perawat data (may be null for create mode)
            $soPerawat = Pelayanan_So_Perawat::where('no_rawat', $nomor_register)->first();

            // Cek status untuk guard masuk ke pemeriksaan perawat: daftar harus 2 dan perawat 0 atau 1
            $ps = Pelayanan_status::where('nomor_register', $nomor_register)->first();
            $statusDaftar = (int) ($ps->status_daftar ?? 0);
            $statusPerawat = (int) ($ps->status_perawat ?? 0);

            // Untuk testing, kita skip guard dulu
            // if ($statusDaftar < 2) {
            //     // Redirect kembali ke index dengan pesan untuk konfirmasi hadir daftar dahulu
            //     return redirect()
            //         ->route('pelayanan.so-perawat.index')
            //         ->with('error', 'Pasien belum konfirmasi hadir pada tahap pendaftaran');
            // }

            // If no patient data from database, use dummy data
            if (! $pelayanan) {
                $dummyPatientData = [
                    'nomor_rm' => 'DUM001',
                    'nama' => 'Pasien Dummy',
                    'nomor_register' => 'DUMREG001',
                    'jenis_kelamin' => 'Laki-laki',
                    'penjamin' => 'Umum',
                    'tanggal_lahir' => '1990-01-01',
                    'umur' => '35 Tahun',
                ];
                $patientData = $dummyPatientData;
            } else {
                // Calculate age
                $umur = ($pelayanan->pasien && $pelayanan->pasien->tanggal_lahir)
                    ? Carbon::parse($pelayanan->pasien->tanggal_lahir)->diffInYears(Carbon::now()).' Tahun'
                    : '0 Tahun';

                // Prepare patient data
                $patientData = [
                    'nomor_rm' => $pelayanan->nomor_rm,
                    'nama' => $pelayanan->pasien->nama ?? ($soPerawat->nama ?? ''),
                    'nomor_register' => $pelayanan->nomor_register,
                    'jenis_kelamin' => $pelayanan->pasien->seks ?? ($soPerawat->seks ?? ''),
                    'penjamin' => optional($pelayanan->pendaftaran->penjamin)->nama ?? ($soPerawat->penjamin ?? ''),
                    'tanggal_lahir' => $pelayanan->pasien->tanggal_lahir ?? ($soPerawat->tanggal_lahir ?? ''),
                    'umur' => $umur,
                    'pst_prol' => $pelayanan->pasien->pst_prol ?? '',
                    'pst_prb' => $pelayanan->pasien->pst_prb ?? '',
                ];
            }

            // Get GCS data
            $gcsEye = Gcs_Eye::all();
            $gcsVerbal = Gcs_Verbal::all();
            $gcsMotorik = Gcs_Motorik::all();
            $gcsKesadaran = Gcs_Kesadaran::all();

            // Get HTT data
            $httPemeriksaan = \App\Models\Module\Master\Data\Medis\Htt_Pemeriksaan::with('htt_subpemeriksaans')->get();

            // Get Alergi data
            $alergiData = \App\Models\Module\Master\Data\Medis\Alergi::all();

            // Fallback: try direct database query if model fails
            if ($alergiData->isEmpty()) {
                try {
                    $alergiData = DB::table('alergi')->get();
                } catch (\Exception $e) {
                    // silent
                }
            }

            // Logging debug alergi dihapus

            // Logging kirim data dihapus

            return Inertia::render('module/pelayanan/so-perawat/pemeriksaan', [
                'pelayanan' => $patientData,
                'so_perawat' => $soPerawat, // null for create mode, data for edit mode
                'gsc_eye' => $gcsEye,
                'gcs_verbal' => $gcsVerbal,
                'gcs_motorik' => $gcsMotorik,
                'gcs_kesadaran' => $gcsKesadaran,
                'htt_pemeriksaan' => $httPemeriksaan,
                'alergi_data' => $alergiData,
                'norawat' => $norawat,
                'mode' => $request->get('mode'), // Pass mode parameter to frontend
            ]);
        } catch (\Exception $e) {
            return Inertia::render('module/pelayanan/so-perawat/pemeriksaan', [
                'errors' => ['error' => 'Gagal memuat data pemeriksaan: '.$e->getMessage()],
            ]);
        }
    }

    /**
     * Store new SO Perawat data
     */
    public function store(Request $request): RedirectResponse
    {
        try {
            $validated = $request->validate([
                'no_rawat' => 'nullable|string',
                'nomor_rm' => 'nullable|string',
                'nama' => 'nullable|string',
                'seks' => 'nullable|string',
                'penjamin' => 'nullable|string',
                'tanggal_lahir' => 'nullable|string',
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
                'kesadaran' => 'nullable|string',
                'summernote' => 'nullable|string',
                'tableData' => 'nullable|string',
                'files' => 'nullable',
            ]);

            // If tensi empty but sistol/distol present, compose it
            if ((empty($validated['tensi']) || $validated['tensi'] === null)
                && ! empty($validated['sistol']) && ! empty($validated['distol'])
            ) {
                $validated['tensi'] = $validated['sistol'].'/'.$validated['distol'];
            }

            // Normalize tableData JSON string to array (follow SIMRS behavior)
            if (! empty($validated['tableData']) && is_string($validated['tableData'])) {
                $decoded = json_decode($validated['tableData'], true);
                $validated['tableData'] = is_array($decoded) ? $decoded : [];
            }

            // Normalisasi UMUR: hitung dari tanggal_lahir agar konsisten (X Tahun)
            if (! empty($validated['tanggal_lahir'])) {
                try {
                    $years = Carbon::parse($validated['tanggal_lahir'])->diffInYears(Carbon::now());
                    $validated['umur'] = $years.' Tahun';
                } catch (\Exception $e) {
                    // abaikan jika format tidak valid, biarkan nilai apa adanya
                }
            }

            // Idempotent save: jika no_rawat sudah ada, isi hanya kolom yang kosong; jika belum ada, create
            $noRawat = $validated['no_rawat'] ?? null;
            if ($noRawat) {
                $existing = Pelayanan_So_Perawat::where('no_rawat', $noRawat)->first();
                if ($existing) {
                    $updates = [];
                    foreach ($existing->getFillable() as $field) {
                        // Lewati primary key dan no_rawat (kecuali jika no_rawat kosong)
                        if ($field === 'id') {
                            continue;
                        }
                        $current = $existing->{$field} ?? null;
                        $incoming = $validated[$field] ?? null;
                        $currentEmpty = ($current === null || $current === '' || (is_array($current) && empty($current)));
                        $incomingHasValue = ! ($incoming === null || $incoming === '' || (is_array($incoming) && empty($incoming)));
                        if ($currentEmpty && $incomingHasValue) {
                            $updates[$field] = $incoming;
                        }
                    }
                    if (! empty($updates)) {
                        $existing->update($updates);
                    }
                } else {
                    Pelayanan_So_Perawat::create($validated);
                }
            } else {
                // Jika no_rawat kosong, fallback ke create biasa
                Pelayanan_So_Perawat::create($validated);
            }

            if (! empty($validated['no_rawat'])) {
                app(PelayananStatusService::class)->tandaiPerawatSelesai($validated['no_rawat']);
            }

            if (str_contains(strtoupper($validated['penjamin']), 'BPJS')) {
                $pelayanan = Pelayanan::with(['pasien', 'pendaftaran.penjamin'])->where('nomor_register', $validated['no_rawat'])->first();

                date_default_timezone_set('UTC');
                $Timestamp = strval(time() - strtotime('1970-01-01 00:00:00'));
                $newTimestamp = $Timestamp * 1000;

                $databpjsws = [
                    'tanggalperiksa' => Carbon::parse($pelayanan->pendaftaran->tanggal_kujungan)->format('Y-m-d'),
                    'kodepoli' => $pelayanan->pendaftaran->poli->kode,
                    'nomorkartu' => $pelayanan->pasien->no_bpjs,
                    'status' => 1,
                    'waktu' => $newTimestamp,
                ];

                // 1) Update antrian terlebih dahulu
                $bpjsUpdateResponse = $this->WsPcareController->update_antrian($databpjsws);
                if ($bpjsUpdateResponse instanceof \Illuminate\Http\JsonResponse) {
                    $bpjsUpdateBody = $bpjsUpdateResponse->getData(true);
                    if (($bpjsUpdateBody['status'] ?? '') === 'error') {
                        Log::error('BPJS update_antrian error', [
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

                // 2) Lalu lakukan add pendaftaran
                $bpjsAddResponse = $this->PcareController->add_pendaftaran($databpjs);
                if ($bpjsAddResponse instanceof \Illuminate\Http\JsonResponse) {
                    $bpjsAddBody = $bpjsAddResponse->getData(true);
                    if (($bpjsAddBody['status'] ?? '') === 'error') {
                        Log::error('BPJS add_pendaftaran error', [
                            'no_rawat' => $validated['no_rawat'] ?? null,
                            'message' => $bpjsAddBody['message'] ?? 'Permintaan BPJS (add pendaftaran) gagal',
                        ]);

                        return redirect()
                            ->back()
                            ->with('error', $bpjsAddBody['message'] ?? 'Permintaan BPJS (add pendaftaran) gagal');
                    }
                }
            }

            // Save to patient history
            $this->savePatientHistory($validated, 'so_perawat_tambah');

            return redirect()
                ->route('pelayanan.so-perawat.index')
                ->with('success', 'SO Perawat berhasil disimpan');
        } catch (\Exception $e) {
            return redirect()
                ->back()
                ->with('error', 'Gagal menyimpan SO Perawat: '.$e->getMessage());
        }
    }

    /**
     * Update SO Perawat data
     */
    public function update(Request $request, string $norawat): RedirectResponse
    {
        try {
            $nomor_register = base64_decode($norawat);

            $validated = $request->validate([
                'no_rawat' => 'nullable|string',
                'nomor_rm' => 'nullable|string',
                'nama' => 'nullable|string',
                'seks' => 'nullable|string',
                'penjamin' => 'nullable|string',
                'tanggal_lahir' => 'nullable|string',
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
                'kesadaran' => 'nullable|string',
                'summernote' => 'nullable|string',
                'tableData' => 'nullable|string',
                'files' => 'nullable',
            ]);

            $so = Pelayanan_So_Perawat::where('no_rawat', $nomor_register)->first();
            if (! $so) {
                return redirect()
                    ->route('pelayanan.so-perawat.index')
                    ->with('error', 'Data SO Perawat tidak ditemukan');
            }

            // If tensi empty but sistol/distol present, compose it
            if ((empty($validated['tensi']) || $validated['tensi'] === null)
                && ! empty($validated['sistol']) && ! empty($validated['distol'])
            ) {
                $validated['tensi'] = $validated['sistol'].'/'.$validated['distol'];
            }

            // Normalisasi tableData JSON dari string ke array
            if (! empty($validated['tableData']) && is_string($validated['tableData'])) {
                $decoded = json_decode($validated['tableData'], true);
                $validated['tableData'] = is_array($decoded) ? $decoded : [];
            }

            // Normalisasi UMUR saat update
            if (! empty($validated['tanggal_lahir'])) {
                try {
                    $years = Carbon::parse($validated['tanggal_lahir'])->diffInYears(Carbon::now());
                    $validated['umur'] = $years.' Tahun';
                } catch (\Exception $e) {
                    // abaikan
                }
            }

            $so->update($validated);

            // Setelah pemeriksaan perawat disimpan, set perawat=2; dokter tetap 0 menunggu hadir dokter
            app(PelayananStatusService::class)->tandaiPerawatSelesai($nomor_register);

            // Save to patient history
            // Pastikan no_rawat ada pada payload history agar enrichment bisa berjalan
            $validated['no_rawat'] = $nomor_register;
            $this->savePatientHistory($validated, 'so_perawat_edit');

            return redirect()
                ->route('pelayanan.so-perawat.index')
                ->with('success', 'SO Perawat berhasil diperbarui');
        } catch (\Exception $e) {
            return redirect()
                ->back()
                ->with('error', 'Gagal memperbarui SO Perawat: '.$e->getMessage());
        }
    }

    /**
     * Edit SO Perawat data for a specific patient
     */
    public function edit(Request $request, string $norawat): InertiaResponse
    {
        return $this->show($request, $norawat);
    }
}
