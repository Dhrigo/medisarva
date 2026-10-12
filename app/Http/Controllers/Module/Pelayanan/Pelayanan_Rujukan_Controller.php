<?php

namespace App\Http\Controllers\Module\Pelayanan;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Module\Integrasi\BPJS\Pcare_Controller;
use App\Models\Module\Master\Data\Medis\Icd10;
use App\Models\Module\Master\Data\Medis\Sarana;
use App\Models\Module\Master\Data\Medis\Spesialis;
use App\Models\Module\Master\Data\Medis\Subspesialis;
use App\Models\Module\Pasien\Pasien_History;
use App\Models\Module\Pelayanan\Pelayanan;
use App\Models\Module\Pelayanan\Pelayanan_Rujukan;
use App\Models\Module\Pelayanan\Pelayanan_Soap_Dokter;
use App\Models\Module\Pelayanan\Pelayanan_Soap_Dokter_Icd;
use App\Models\Module\Pelayanan\Pelayanan_Soap_Dokter_Obat;
use App\Models\Module\Pelayanan\Pelayanan_status;
use App\Models\Settings\Set_Bpjs;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class Pelayanan_Rujukan_Controller extends Controller
{
    /**
     * Display the rujukan form for a specific patient
     */
    public function show(Request $request, $norawat): InertiaResponse
    {
        try {
            // Decode nomor register - handle both base64 and plain text
            $nomor_register = base64_decode($norawat, true);
            if ($nomor_register === false) {
                $nomor_register = $norawat; // Use plain text if decode fails
            }

            Log::info('Rujukan show called', [
                'norawat_param' => $norawat,
                'nomor_register' => $nomor_register,
            ]);

            // Get patient data
            $pelayanan = Pelayanan::with(['pasien.jenisKelamin', 'pendaftaran.penjamin', 'pelayanan_soap'])
                ->where('nomor_register', $nomor_register)
                ->first();

            Log::info('Pelayanan query result', [
                'found' => $pelayanan ? 'yes' : 'no',
                'nomor_register' => $nomor_register,
            ]);

            // If no patient data from database, use dummy data
            if (! $pelayanan) {
                Log::warning('Pelayanan not found, using dummy data', ['nomor_register' => $nomor_register]);

                $dummyPatientData = [
                    'nomor_rm' => 'DUM001',
                    'nama' => 'Pasien Dummy',
                    'nomor_register' => 'DUMREG001',
                    'jenis_kelamin' => 'Laki-laki',
                    'penjamin' => 'Umum',
                    'tanggal_lahir' => '1990-01-01',
                    'umur' => '35 Tahun',
                    'no_bpjs' => '123456789012345',
                    'kode_icd10' => '',
                    'nama_icd10' => '',
                ];
                $patientData = $dummyPatientData;
            } else {
                // Calculate age in years, months, and days
                $umur = '0 Tahun';
                if ($pelayanan->pasien && $pelayanan->pasien->tanggal_lahir) {
                    $birthDate = Carbon::parse($pelayanan->pasien->tanggal_lahir);
                    $now = Carbon::now();

                    $years = (int) $birthDate->diffInYears($now);
                    $months = (int) $birthDate->copy()->addYears($years)->diffInMonths($now);
                    $days = (int) $birthDate->copy()->addYears($years)->addMonths($months)->diffInDays($now);

                    $umurParts = [];
                    if ($years > 0) {
                        $umurParts[] = $years.' Tahun';
                    }
                    if ($months > 0) {
                        $umurParts[] = $months.' Bulan';
                    }
                    if ($days > 0) {
                        $umurParts[] = $days.' Hari';
                    }

                    $umur = ! empty($umurParts) ? implode(' ', $umurParts) : '0 Hari';
                }

                // Get ICD10 diagnosis from SOAP
                $kodeIcd10 = '';
                $namaIcd10 = '';
                if ($pelayanan->pelayanan_soap) {
                    $soapIcd = Pelayanan_Soap_Dokter_Icd::where('no_rawat', $pelayanan->nomor_register)
                        ->where('nomor_rm', $pelayanan->nomor_rm)
                        ->first();

                    if ($soapIcd) {
                        $kodeIcd10 = $soapIcd->kode_icd10 ?? '';
                        // Get ICD10 name
                        $icd10 = Icd10::where('kode', $kodeIcd10)->first();
                        $namaIcd10 = $icd10->nama ?? '';
                    }
                }

                // Prepare patient data
                $patientData = [
                    'nomor_rm' => $pelayanan->nomor_rm,
                    'nama' => $pelayanan->pasien->nama ?? '',
                    'nomor_register' => $pelayanan->nomor_register,
                    'jenis_kelamin' => optional($pelayanan->pasien->jenisKelamin)->nama ?? $pelayanan->pasien->seks ?? '',
                    'penjamin' => optional($pelayanan->pendaftaran->penjamin)->nama ?? '',
                    'tanggal_lahir' => $pelayanan->pasien->tanggal_lahir ?? '',
                    'umur' => $umur,
                    'no_bpjs' => $pelayanan->pasien->no_bpjs ?? '',
                    'kode_icd10' => $kodeIcd10,
                    'nama_icd10' => $namaIcd10,
                ];
            }

            // Ambil data rujukan yang sudah ada (jika ada)
            $existingRujukan = Pelayanan_Rujukan::with('latestDetail')
                ->where('nomor_register', $nomor_register)
                ->first();

            // Ambil data master dari database
            $sarana = Sarana::select('kode', 'nama')->get()->toArray();
            $spesialis = Spesialis::select('id', 'kode', 'nama')->get()->toArray();
            // Get subspesialis with id_spesialis for filtering
            $subspesialis = Subspesialis::select('kode', 'nama', 'id_spesialis')->get()->toArray();

            // Debug logging
            Log::info('Data Master Count', [
                'sarana_count' => count($sarana),
                'spesialis_count' => count($spesialis),
                'subspesialis_count' => count($subspesialis),
            ]);

            Log::info('Data being sent to frontend', [
                'pelayanan' => $patientData,
                'sarana_count' => count($sarana),
                'spesialis_count' => count($spesialis),
                'subspesialis_count' => count($subspesialis),
                'has_existing_rujukan' => $existingRujukan ? 'yes' : 'no',
            ]);

            return Inertia::render('module/pelayanan/rujukan/rujukan', [
                'pelayanan' => $patientData,
                'sarana' => $sarana,
                'spesialis' => $spesialis,
                'subspesialis' => $subspesialis,
                'existingRujukan' => $existingRujukan,
            ]);
        } catch (\Exception $e) {
            Log::error('Error loading rujukan form: '.$e->getMessage());

            // Return with default data to prevent frontend errors
            return Inertia::render('module/pelayanan/rujukan/rujukan', [
                'pelayanan' => [
                    'nomor_rm' => '',
                    'nama' => '',
                    'nomor_register' => '',
                    'jenis_kelamin' => '',
                    'penjamin' => '',
                    'tanggal_lahir' => '',
                    'umur' => '',
                    'no_bpjs' => '',
                    'kode_icd10' => '',
                    'nama_icd10' => '',
                ],
                'sarana' => [],
                'spesialis' => [],
                'subspesialis' => [],
                'existingRujukan' => null,
                'errors' => ['error' => 'Gagal memuat data rujukan: '.$e->getMessage()],
            ]);
        }
    }

    /**
     * Store a new rujukan
     */
    public function store(Request $request)
    {
        try {
            // Validate request data
            $validated = $request->validate([
                'tujuan_rujukan' => 'required|string',
                'opsi_rujukan' => 'required|string',
                // Add more validation rules as needed
            ]);

            // Check for duplicate rujukan
            $existingRujukan = Pelayanan_Rujukan::where('nomor_register', $request->input('no_rawat'))->first();

            if ($existingRujukan) {
                if ($request->header('X-Requested-With') === 'XMLHttpRequest' && ! $request->header('X-Inertia')) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Rujukan untuk pasien ini sudah ada. Tidak dapat membuat rujukan duplikat.',
                    ], 400);
                }

                return redirect()->back()->with('error', 'Rujukan untuk pasien ini sudah ada. Tidak dapat membuat rujukan duplikat.');
            }

            // Extract faskes details from the faskes_detail object
            $faskesDetail = $request->input('faskes_detail', []);

            // Prepare rujukan data
            $rujukanHeaderData = [
                'nomor_rm' => $request->input('nomor_rm'),
                'nomor_register' => $request->input('no_rawat'),
                'penjamin' => $request->input('penjamin'),
                'tanggal_rujukan' => $request->input('tanggal_rujukan') ?? $request->input('tanggal_rujukan_khusus'),
            ];

            $rujukanDetailData = [
                'jenis_rujukan' => 'sakit',
                'tujuan_rujukan' => $validated['tujuan_rujukan'],
                'opsi_rujukan' => $validated['opsi_rujukan'],
                'sarana' => $request->input('sarana'),
                'kategori_rujukan' => $request->input('kategori_rujukan'),
                'alasanTacc' => $request->input('alasanTacc'),
                'spesialis' => $request->input('spesialis'),
                'sub_spesialis' => $request->input('sub_spesialis'),
                'tujuan_rujukan_spesialis' => $request->input('tujuan_rujukan_spesialis'),
                'igd_rujukan_khusus' => $request->input('igd_rujukan_khusus'),
                'subspesialis_khusus' => $request->input('subspesialis_khusus'),
                'tanggal_rujukan_khusus' => $request->input('tanggal_rujukan_khusus'),
                'tujuan_rujukan_khusus' => $request->input('tujuan_rujukan_khusus'),
                // Informasi Faskes dari faskes_detail object
                'nama_faskes' => $faskesDetail['nmppk'] ?? null,
                'alamat_faskes' => $faskesDetail['alamatPpk'] ?? null,
                'telepon_faskes' => $faskesDetail['telpPpk'] ?? null,
                'kelas' => $faskesDetail['kelas'] ?? null,
                'kecamatan' => $faskesDetail['nmkc'] ?? null,
                'jarak' => $faskesDetail['distance'] ?? null,
                'jam_buka' => $faskesDetail['jadwal'] ?? null,
                'kapasitas' => $faskesDetail['kapasitas'] ?? null,
                'jumlah_rujukan' => $faskesDetail['jmlRujuk'] ?? null,
                'persentase_kapasitas' => $faskesDetail['persentase'] ?? null,
            ];

            // Kirim ke BPJS jika pasien BPJS
            $bpjsResponse = null;
            $bpjsSuccess = false;
            $rujukan = null;
            $created = null;

            if (strtoupper($request->input('penjamin')) === 'BPJS' || strtoupper($request->input('penjamin')) === 'JKN') {
                try {
                    Log::info('Attempting to send rujukan to BPJS PCare');

                    // Prepare data for BPJS
                    $pcareController = new Pcare_Controller;

                    // Get pelayanan data for complete kunjungan info
                    $pelayanan = Pelayanan::with(['pasien', 'poli', 'dokter'])->where('nomor_register', $request->input('no_rawat'))->first();

                    // Get SOAP data from pelayanan_soap_dokters table
                    $soap = Pelayanan_Soap_Dokter::where('no_rawat', $request->input('no_rawat'))
                        ->where('nomor_rm', $request->input('nomor_rm'))
                        ->first();

                    // Get ICD diagnosis
                    $icdData = Pelayanan_Soap_Dokter_Icd::where('no_rawat', $request->input('no_rawat'))
                        ->where('nomor_rm', $request->input('nomor_rm'))
                        ->first();

                    // Get obat/terapi
                    $obatData = Pelayanan_Soap_Dokter_Obat::where('no_rawat', $request->input('no_rawat'))
                        ->where('nomor_rm', $request->input('nomor_rm'))
                        ->get();

                    // Parse tableData JSON to readable keluhan string
                    $keluhanText = '';
                    if ($soap && $soap->tableData) {
                        $tableData = is_string($soap->tableData) ? json_decode($soap->tableData, true) : $soap->tableData;
                        if (isset($tableData['keluhanList']) && is_array($tableData['keluhanList'])) {
                            $keluhanParts = [];
                            foreach ($tableData['keluhanList'] as $item) {
                                $keluhan = $item['keluhan'] ?? '';
                                $durasi = $item['durasi'] ?? '';
                                if ($keluhan) {
                                    $keluhanParts[] = $keluhan.($durasi ? ' sejak '.$durasi : '');
                                }
                            }
                            $keluhanText = implode(', ', $keluhanParts);
                        }
                    }

                    // Build rujukan data for PCare (format lengkap kunjungan)
                    $rujukanData = [
                        'noKunjungan' => null, // Will be generated by PCare
                        'noKartu' => $pelayanan->pasien->no_bpjs,
                        'tglDaftar' => date('d-m-Y', strtotime($pelayanan->tanggal_kujungan)),
                        'kdPoli' => $pelayanan->poli->kode,
                        'keluhan' => $keluhanText ?: 'Rujukan',
                        'kdSadar' => $soap->kesadaran ?? '04',
                        'sistole' => (int) ($soap->sistol),
                        'diastole' => (int) ($soap->distol),
                        'beratBadan' => (int) ($soap->berat),
                        'tinggiBadan' => (int) ($soap->tinggi),
                        'respRate' => (int) ($soap->rr),
                        'heartRate' => (int) ($soap->nadi),
                        'lingkarPerut' => (int) ($soap->lingkar_perut ?? 0),
                        'kdStatusPulang' => '4', // 4 = Rujuk
                        'tglPulang' => date('d-m-Y', strtotime($request->input('tanggal_rujukan') ?? $request->input('tanggal_rujukan_khusus') ?? 'now')),
                        'kdDokter' => $pelayanan->dokter->kode,
                        'kdDiag1' => $icdData->kode_icd10 ?? $request->input('kode_icd10'),
                        'kdDiag2' => null,
                        'kdDiag3' => null,
                        'kdPoliRujukInternal' => null,
                        'rujukLanjut' => [
                            'kdppk' => $request->input('tujuan_rujukan_spesialis') ?? $request->input('tujuan_rujukan_khusus'),
                            'tglEstRujuk' => date('d-m-Y', strtotime($request->input('tanggal_rujukan') ?? $request->input('tanggal_rujukan_khusus') ?? 'now')),
                            // Jika rujukan KHUSUS, subSpesialis = null
                            'subSpesialis' => $request->input('igd_rujukan_khusus') ? null : [
                                'kdSubSpesialis1' => $request->input('sub_spesialis') ?? '',
                                'kdSarana' => $request->input('sarana') ?? null,
                            ],
                            // Jika rujukan KHUSUS, khusus = object, jika SPESIALIS = null
                            'khusus' => $request->input('igd_rujukan_khusus') ? [
                                'kdKhusus' => $request->input('igd_rujukan_khusus'),
                                'kdSubSpesialis' => $request->input('subspesialis_khusus') ?? null,
                                'catatan' => $request->input('catatan_rujukan_khusus') ?? 'Rujukan Khusus',
                            ] : null,
                        ],
                        'kdTacc' => (int) ($request->input('kategori_rujukan') ?? -1),
                        'alasanTacc' => $request->input('alasanTacc'),
                        'anamnesa' => $soap->anamnesa,
                        'alergiMakan' => '00',
                        'alergiUdara' => '00',
                        'alergiObat' => '00',
                        'kdPrognosa' => '01',
                        'terapiObat' => $obatData->isNotEmpty() ? $obatData->pluck('nama_obat')->implode(', ') : ($soap->terapi ?? 'tidak ada obat'),
                        'terapiNonObat' => $soap->plan ?? '',
                        'bmhp' => '',
                        'suhu' => (string) ($soap->suhu ?? '36.5'),
                    ];

                    Log::info('Rujukan data to be sent to BPJS PCare:', $rujukanData);

                    // Call PCare API to create rujukan
                    $bpjsResponseObj = $pcareController->add_rujukan($rujukanData);

                    // Convert JsonResponse to array
                    if ($bpjsResponseObj instanceof JsonResponse) {
                        $bpjsResponse = json_decode($bpjsResponseObj->getContent(), true);
                    } else {
                        $bpjsResponse = $bpjsResponseObj;
                    }

                    // Check if response is successful (support both formats)
                    $isSuccess = false;

                    // Format 1: metaData.code = 200/201
                    if (isset($bpjsResponse['metaData']) && in_array($bpjsResponse['metaData']['code'], [200, 201])) {
                        $isSuccess = true;
                    }

                    // Format 2: status = "success"
                    if (isset($bpjsResponse['status']) && $bpjsResponse['status'] === 'success') {
                        $isSuccess = true;
                    }

                    if ($bpjsResponse && $isSuccess) {
                        $bpjsSuccess = true;

                        // Extract kode_sip/noKunjungan
                        $kodeSip = null;

                        // Format 1: Encrypted response with noRujukan
                        if (isset($bpjsResponse['response']) && is_string($bpjsResponse['response'])) {
                            // Decode the encrypted response using PCare method
                            $decryptedResponse = $pcareController->stringDecrypt($bpjsResponse['response']);

                            if ($decryptedResponse) {
                                $responseData = json_decode($decryptedResponse, true);
                                // Extract noRujukan as kode_sip
                                $kodeSip = $responseData['noRujukan'] ?? null;

                                Log::info('Decoded BPJS response', [
                                    'decrypted' => $decryptedResponse,
                                    'kode_sip' => $kodeSip,
                                ]);
                            }
                        }

                        // Format 2: Direct data array with noKunjungan
                        if (! $kodeSip && isset($bpjsResponse['data']) && is_array($bpjsResponse['data'])) {
                            foreach ($bpjsResponse['data'] as $item) {
                                if (isset($item['field']) && $item['field'] === 'noKunjungan' && isset($item['message'])) {
                                    $kodeSip = $item['message'];
                                    break;
                                }
                            }
                        }

                        Log::info('Rujukan successfully sent to BPJS PCare', [
                            'response' => $bpjsResponse,
                            'kode_sip' => $kodeSip,
                        ]);
                    } else {
                        Log::warning('Failed to send rujukan to BPJS PCare', ['response' => $bpjsResponse]);
                    }

                } catch (\Exception $e) {
                    Log::error('Error sending rujukan to BPJS PCare: '.$e->getMessage());
                }
            }

            // Save to database only if:
            // 1. Non-BPJS patient (UMUM), OR
            // 2. BPJS patient AND BPJS response is successful
            $shouldSave = false;
            $errorMessage = '';

            if (strtoupper($request->input('penjamin')) === 'BPJS' || strtoupper($request->input('penjamin')) === 'JKN') {
                // For BPJS patients, only save if BPJS was successful
                // if ($bpjsSuccess) {
                //     $shouldSave = true;
                // } else {
                //     $errorMessage = 'Gagal mengirim rujukan ke BPJS. Data tidak disimpan.';
                //     Log::warning('Rujukan not saved because BPJS submission failed');
                // }
                $shouldSave = true;
            } else {
                // For non-BPJS patients, always save
                $shouldSave = true;
            }

            if ($shouldSave) {
                // Create header
                $rujukan = Pelayanan_Rujukan::create($rujukanHeaderData);

                // Create detail
                $created = $rujukan->details()->create($rujukanDetailData);

                // Update with BPJS response if applicable
                if ($bpjsSuccess && isset($kodeSip)) {
                    $created->update([
                        'response_bpjs' => $bpjsResponse,
                        'kode_sip' => $kodeSip,
                    ]);
                }

                $created = Rujukan::create($rujukanData);

                // Simpan ke Pasien History (best-effort)
                try {
                    $pelayananRow = Pelayanan::with('pasien')
                        ->where('nomor_register', (string) $request->input('no_rawat', ''))
                        ->first();
                    $namaPasien = optional(optional($pelayananRow)->pasien)->nama ?? '';
                    Pasien_History::create([
                        'no_rm' => (string) $request->input('nomor_rm', ''),
                        'nama' => $namaPasien,
                        'history' => [
                            'type' => 'rujukan_tambah',
                            'nomor_register' => (string) $request->input('no_rawat', ''),
                            'tujuan_rujukan' => (string) $validated['tujuan_rujukan'],
                            'opsi_rujukan' => (string) $validated['opsi_rujukan'],
                            'spesialis' => (string) $request->input('spesialis', ''),
                            'sub_spesialis' => (string) $request->input('sub_spesialis', ''),
                            'tanggal_rujukan' => (string) $request->input('tanggal_rujukan', ''),
                            'tujuan_rujukan_spesialis' => (string) $request->input('tujuan_rujukan_spesialis', ''),
                            'igd_rujukan_khusus' => (string) $request->input('igd_rujukan_khusus', ''),
                            'subspesialis_khusus' => (string) $request->input('subspesialis_khusus', ''),
                            'tanggal_rujukan_khusus' => (string) $request->input('tanggal_rujukan_khusus', ''),
                            'tujuan_rujukan_khusus' => (string) $request->input('tujuan_rujukan_khusus', ''),
                        ],
                    ]);
                } catch (\Exception $e) {
                    Log::error('Failed to save Pasien_History (rujukan_tambah): '.$e->getMessage());
                }

                // Update pelayanan status to mark as completed
                try {
                    Pelayanan_status::updateOrCreate(
                        ['nomor_register' => $request->input('no_rawat')],
                        [
                            'status_dokter' => 4,    // Selesai pendaftaran
                        ]
                    );
                } catch (\Exception $e) {
                    Log::error('Failed to update Pelayanan_status Rujukan Store: '.$e->getMessage());
                }
            } else {
                // Don't save, return error
                if ($request->header('X-Requested-With') === 'XMLHttpRequest' && ! $request->header('X-Inertia')) {
                    return response()->json([
                        'success' => false,
                        'message' => $errorMessage,
                        'bpjs_response' => $bpjsResponse,
                    ], 400);
                }

                return redirect()->back()->with('error', $errorMessage);
            }

            // Hanya return JSON untuk AJAX murni (bukan Inertia)
            // Inertia request harus mendapat redirect response
            if ($request->header('X-Requested-With') === 'XMLHttpRequest' && ! $request->header('X-Inertia')) {
                return response()->json([
                    'success' => true,
                    'message' => 'Rujukan berhasil disimpan ke database'.($bpjsSuccess ? ' dan terkirim ke BPJS' : ''),
                    'id' => $rujukan->id,
                    'data' => $rujukan,
                    'bpjs_sent' => $bpjsSuccess,
                    'bpjs_response' => $bpjsResponse,
                ]);
            }

            // Redirect ke halaman daftar SOAP dokter
            return redirect()->route('pelayanan.soap-dokter.index')
                ->with('success', 'Rujukan berhasil disimpan ke database'.($bpjsSuccess ? ' dan terkirim ke BPJS' : ''));
        } catch (\Exception $e) {
            if ($request->header('X-Requested-With') === 'XMLHttpRequest' && ! $request->header('X-Inertia')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal menyimpan rujukan: '.$e->getMessage(),
                ], $e instanceof ConnectionException ? 502 : 500);
            }

            return redirect()->back()->with('error', 'Gagal menyimpan rujukan: '.$e->getMessage());
        }
    }

    /**
     * Update an existing rujukan
     */
    public function update(Request $request, $norawat)
    {
        try {
            // Validate request data
            $validated = $request->validate([
                'jenis_rujukan' => 'required|string',
                'tujuan_rujukan' => 'required|string',
                'opsi_rujukan' => 'required|string',
                // Add more validation rules as needed
            ]);

            // Update in database by nomor_register
            $rujukan = Pelayanan_Rujukan::where('nomor_register', $norawat)->first();
            if (! $rujukan) {
                // If not exist, create new header
                $rujukan = Pelayanan_Rujukan::create([
                    'nomor_rm' => $request->input('nomor_rm'),
                    'nomor_register' => $norawat,
                    'penjamin' => $request->input('penjamin'),
                    'tanggal_rujukan' => $request->input('tanggal_rujukan') ?? $request->input('tanggal_rujukan_khusus'),
                ]);
            } else {
                // Update header
                $rujukan->update([
                    'penjamin' => $request->input('penjamin', $rujukan->penjamin),
                    'tanggal_rujukan' => $request->input('tanggal_rujukan') ?? $request->input('tanggal_rujukan_khusus') ?? $rujukan->tanggal_rujukan,
                ]);
            }

            // Create new detail (for revision history)
            $rujukan->details()->create([
                'jenis_rujukan' => $validated['jenis_rujukan'],
                'tujuan_rujukan' => $validated['tujuan_rujukan'],
                'opsi_rujukan' => $validated['opsi_rujukan'],
                // Spesialis
                'sarana' => $request->input('sarana'),
                'kategori_rujukan' => $request->input('kategori_rujukan'),
                'alasanTacc' => $request->input('alasanTacc'),
                'spesialis' => $request->input('spesialis'),
                'sub_spesialis' => $request->input('sub_spesialis'),
                'tujuan_rujukan_spesialis' => $request->input('tujuan_rujukan_spesialis'),
                // Rujukan Khusus
                'igd_rujukan_khusus' => $request->input('igd_rujukan_khusus'),
                'subspesialis_khusus' => $request->input('subspesialis_khusus'),
                'tanggal_rujukan_khusus' => $request->input('tanggal_rujukan_khusus'),
                'tujuan_rujukan_khusus' => $request->input('tujuan_rujukan_khusus'),
            ]);

            if ($request->header('X-Requested-With') === 'XMLHttpRequest' && ! $request->header('X-Inertia')) {
                return response()->json([
                    'success' => true,
                    'message' => 'Rujukan berhasil diperbarui',
                    'id' => $rujukan->id,
                ]);
            }

            // Simpan ke Pasien History (best-effort)
            try {
                $pelayananRow = Pelayanan::with('pasien')
                    ->where('nomor_register', (string) $norawat)
                    ->first();
                $namaPasien = optional(optional($pelayananRow)->pasien)->nama ?? '';
                Pasien_History::create([
                    'no_rm' => (string) $request->input('nomor_rm', ''),
                    'nama' => $namaPasien,
                    'history' => [
                        'type' => 'rujukan_edit',
                        'nomor_register' => (string) $norawat,
                        'jenis_rujukan' => (string) $validated['jenis_rujukan'],
                        'tujuan_rujukan' => (string) $validated['tujuan_rujukan'],
                        'opsi_rujukan' => (string) $validated['opsi_rujukan'],
                        'spesialis' => (string) $request->input('spesialis', ''),
                        'sub_spesialis' => (string) $request->input('sub_spesialis', ''),
                        'tanggal_rujukan' => (string) $request->input('tanggal_rujukan', ''),
                        'tujuan_rujukan_spesialis' => (string) $request->input('tujuan_rujukan_spesialis', ''),
                        'igd_rujukan_khusus' => (string) $request->input('igd_rujukan_khusus', ''),
                        'subspesialis_khusus' => (string) $request->input('subspesialis_khusus', ''),
                        'tanggal_rujukan_khusus' => (string) $request->input('tanggal_rujukan_khusus', ''),
                        'tujuan_rujukan_khusus' => (string) $request->input('tujuan_rujukan_khusus', ''),
                    ],
                ]);
            } catch (\Exception $e) {
                Log::error('Failed to save Pasien_History (rujukan_edit): '.$e->getMessage());
            }

            return redirect()
                ->back()
                ->with('success', 'Rujukan berhasil diperbarui');
        } catch (\Exception $e) {
            if ($request->header('X-Requested-With') === 'XMLHttpRequest' && ! $request->header('X-Inertia')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal memperbarui rujukan: '.$e->getMessage(),
                ], $e instanceof ConnectionException ? 502 : 500);
            }

            return redirect()->back()->with('error', 'Gagal memperbarui rujukan: '.$e->getMessage());
        }
    }

    /**
     * Get subspesialis by id spesialis (API endpoint)
     */
    public function getSubSpesialis($id)
    {
        $subspesialis = Subspesialis::where('id_spesialis', $id)->get(['kode', 'nama']);

        return response()->json($subspesialis);
    }

    /**
     * Proxy: Get faskes rujukan by subspesialis and sarana (PCare)
     */
    public function pcareFaskesRujukanSubspesialis(Request $request)
    {
        $validated = $request->validate([
            'subspesialis' => 'required|string',
            'sarana' => 'required|string',
            'tgl' => 'required|date_format:Y-m-d',
        ]);

        try {
            $pcare = app(Pcare_Controller::class);
            $tglFormatted = Carbon::createFromFormat('Y-m-d', $validated['tgl'])->format('d-m-Y');

            return $pcare->get_faskes_rujukan_subspesialis(
                $validated['subspesialis'],
                $validated['sarana'],
                $tglFormatted
            );
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], $e instanceof ConnectionException ? 502 : 500);
        }
    }

    /**
     * Proxy: Get faskes rujukan khusus by jenis khusus and no kartu (PCare)
     */
    public function pcareFaskesRujukanKhusus(Request $request)
    {
        $validated = $request->validate([
            'khusus' => 'required|string',
            'nokartu' => 'required|string',
            'tgl' => 'required|date_format:Y-m-d',
        ]);

        try {
            $pcare = app(Pcare_Controller::class);
            $tglFormatted = Carbon::createFromFormat('Y-m-d', $validated['tgl'])->format('d-m-Y');

            return $pcare->get_faskes_rujukan_khusus(
                $validated['khusus'],
                $validated['nokartu'],
                $tglFormatted
            );
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], $e instanceof ConnectionException ? 502 : 500);
        }
    }

    /**
     * Proxy: Get faskes rujukan khusus subspesialis (PCare)
     */
    public function pcareFaskesRujukanKhususSubspesialis(Request $request)
    {
        $validated = $request->validate([
            'khusus' => 'required|string',
            'subspesialis' => 'required|string',
            'nokartu' => 'required|string',
            'tgl' => 'required|date_format:Y-m-d',
        ]);

        try {
            $pcare = app(Pcare_Controller::class);
            $tglFormatted = Carbon::createFromFormat('Y-m-d', $validated['tgl'])->format('d-m-Y');

            return $pcare->get_faskes_rujukan_khusus_subspesialis(
                $validated['khusus'],
                $validated['subspesialis'],
                $validated['nokartu'],
                $tglFormatted
            );
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], $e instanceof ConnectionException ? 502 : 500);
        }
    }

    /**
     * Cetak surat rujukan ke PDF (Full - dengan rujukan balik)
     */
    public function cetakSuratRujukanBalik($no_rawat)
    {
        // Decode nomor register from route param if base64, fallback to raw
        $nomor_register = base64_decode($no_rawat, true) ?: $no_rawat;

        // Ambil data pelayanan beserta relasi yang umum dipakai
        $pelayanan = Pelayanan::with(['poli', 'dokter.namauser', 'pasien', 'pendaftaran.penjamin'])
            ->where('nomor_register', $nomor_register)
            ->first();

        if (! $pelayanan) {
            abort(404, 'Data tidak ditemukan');
        }

        // Ambil rujukan yang sudah disimpan
        $rujukan = Pelayanan_Rujukan::with('latestDetail')->where('nomor_register', $nomor_register)->first();
        $detail = $rujukan ? $rujukan->latestDetail : null;

        // Get diagnosis from SOAP ICD
        $diagnosa = null;
        $soapIcd = Pelayanan_Soap_Dokter_Icd::where('no_rawat', $nomor_register)
            ->where('nomor_rm', $pelayanan->nomor_rm)
            ->first();

        if ($soapIcd && $soapIcd->kode_icd10) {
            $icd10 = Icd10::where('kode', $soapIcd->kode_icd10)->first();
            if ($icd10) {
                $diagnosa = (object) [
                    'kode_icd10' => $soapIcd->kode_icd10,
                    'nama_icd10' => $icd10->nama,
                ];
            }
        }

        // Get subspesialis name
        $subspesialisNama = '-';
        if ($detail) {
            $subspesKode = $detail->sub_spesialis ?? $detail->subspesialis_khusus;
            if ($subspesKode) {
                $subspesialis = Subspesialis::where('kode', $subspesKode)->first();
                $subspesialisNama = $subspesialis ? $subspesialis->nama : $subspesKode;
            }
        }

        // Get faskes location name from detail
        $lokasiNama = '-';
        if ($detail && $detail->nama_faskes) {
            $lokasiNama = $detail->nama_faskes;
        } elseif ($detail) {
            $lokasiNama = $detail->tujuan_rujukan_spesialis ?? $detail->tujuan_rujukan_khusus ?? '-';
        }

        // Nama fasilitas (FKTP) dari config aplikasi sebagai fallback
        $fktp = config('app.name', 'KLINIK PRATAMA');

        // Convert jenis kelamin: 1 = L, 2 = P
        $jenisKelamin = '-';
        if ($pelayanan->pasien) {
            $seks = $pelayanan->pasien->seks;
            if ($seks == 1 || $seks == '1') {
                $jenisKelamin = 'L';
            } elseif ($seks == 2 || $seks == '2') {
                $jenisKelamin = 'P';
            } else {
                $jenisKelamin = $seks; // fallback if already L/P
            }
        }

        // Get BPJS settings for kedeputian_wilayah and kantor_cabang
        $setBpjs = Set_Bpjs::first();
        $kedeputianWilayah = $setBpjs->kedeputian_wilayah ?? config('rujukan.kedeputian_wilayah', 'KEDEPUTIAN WILAYAH IV');
        $kantorCabang = $setBpjs->kantor_cabang ?? config('rujukan.kantor_cabang', 'TIGARAKSA');

        // Calculate berlaku sampai (90 days from rujukan date)
        $berlakuSampai = null;
        if ($rujukan && $rujukan->tanggal_rujukan) {
            $berlakuSampai = date('Y-m-d', strtotime($rujukan->tanggal_rujukan.' +90 days'));
        }

        // Convert kelas_bpjs from Roman to Arabic (Kelas I -> 1, Kelas II -> 2, etc)
        $kelasBpjs = optional($pelayanan->pasien)->kelas_bpjs ?? '3';
        $kelasBpjs = $this->convertRomanToArabic($kelasBpjs);

        $data = [
            // Header BPJS Info
            'kedeputian_wilayah' => $kedeputianWilayah,
            'kantor_cabang' => $kantorCabang,

            // Rujukan Info
            'no_rujukan' => $detail->kode_sip ?? $pelayanan->kunjungan ?? $nomor_register,
            'fktp' => $fktp,
            'kabupaten_kota' => config('rujukan.kabupaten_kota', 'KABUPATEN TANGERANG'),

            // Patient Info
            'nama_pasien' => optional($pelayanan->pasien)->nama ?? '-',
            'nomor_rm' => $pelayanan->nomor_rm ?? '-',
            'tanggal_lahir' => optional($pelayanan->pasien)->tanggal_lahir ?? '-',
            'jenis_kelamin' => $jenisKelamin,
            'no_bpjs' => optional($pelayanan->pasien)->no_bpjs ?? '-',
            'status' => $kelasBpjs,

            // Referral Destination
            'subspesialis' => $subspesialisNama,
            'lokasi' => $lokasiNama,

            // Diagnosis & Treatment
            'diagnosa' => $diagnosa,
            'catatan' => $detail->alasanTacc ?? '',
            'telah_diberikan' => '',

            // Footer Info
            'tanggal_rujukan' => $rujukan->tanggal_rujukan ?? date('Y-m-d'),
            'tanggal_kunjungan' => $rujukan->tanggal_rujukan ?? date('Y-m-d'),
            'jadwal_praktek' => $detail->jam_buka ?? 'Sesuai jadwal praktek',
            'berlaku_sampai' => $berlakuSampai,
            'dokter_pengirim' => optional(optional($pelayanan->dokter)->namauser)->name ?? 'DOKTER',
        ];

        $pdf = Pdf::loadView('pdf.rujukan_full', $data)->setPaper('a4', 'portrait');
        $namaPasienClean = Str::slug($pelayanan->pasien->nama ?? 'pasien', '_');
        $tanggal = date('Y-m-d');

        return $pdf->stream('rujukan-'.$tanggal.'-'.$namaPasienClean.'.pdf');
    }

    /**
     * Cetak surat rujukan ke PDF (Single - tanpa rujukan balik)
     */
    public function cetakSuratRujukan($no_rawat)
    {
        // Decode nomor register from route param if base64, fallback to raw
        $nomor_register = base64_decode($no_rawat, true) ?: $no_rawat;

        // Ambil data pelayanan beserta relasi yang umum dipakai
        $pelayanan = Pelayanan::with(['poli', 'dokter.namauser', 'pasien', 'pendaftaran.penjamin'])
            ->where('nomor_register', $nomor_register)
            ->first();

        if (! $pelayanan) {
            abort(404, 'Data tidak ditemukan');
        }

        // Ambil rujukan yang sudah disimpan
        $rujukan = Pelayanan_Rujukan::with('latestDetail')->where('nomor_register', $nomor_register)->first();
        $detail = $rujukan ? $rujukan->latestDetail : null;

        // Get diagnosis from SOAP ICD
        $diagnosa = null;
        $soapIcd = Pelayanan_Soap_Dokter_Icd::where('no_rawat', $nomor_register)
            ->where('nomor_rm', $pelayanan->nomor_rm)
            ->first();

        if ($soapIcd && $soapIcd->kode_icd10) {
            $icd10 = Icd10::where('kode', $soapIcd->kode_icd10)->first();
            if ($icd10) {
                $diagnosa = (object) [
                    'kode_icd10' => $soapIcd->kode_icd10,
                    'nama_icd10' => $icd10->nama,
                ];
            }
        }

        // Get subspesialis name
        $subspesialisNama = '-';
        if ($detail) {
            $subspesKode = $detail->sub_spesialis ?? $detail->subspesialis_khusus;
            if ($subspesKode) {
                $subspesialis = Subspesialis::where('kode', $subspesKode)->first();
                $subspesialisNama = $subspesialis ? $subspesialis->nama : $subspesKode;
            }
        }

        // Get faskes location name from detail
        $lokasiNama = '-';
        if ($detail && $detail->nama_faskes) {
            $lokasiNama = $detail->nama_faskes;
        } elseif ($detail) {
            $lokasiNama = $detail->tujuan_rujukan_spesialis ?? $detail->tujuan_rujukan_khusus ?? '-';
        }

        // Nama fasilitas (FKTP) dari config aplikasi sebagai fallback
        $fktp = config('app.name', 'KLINIK PRATAMA');

        // Convert jenis kelamin: 1 = L, 2 = P
        $jenisKelamin = '-';
        if ($pelayanan->pasien) {
            $seks = $pelayanan->pasien->seks;
            if ($seks == 1 || $seks == '1') {
                $jenisKelamin = 'L';
            } elseif ($seks == 2 || $seks == '2') {
                $jenisKelamin = 'P';
            } else {
                $jenisKelamin = $seks; // fallback if already L/P
            }
        }

        // Get BPJS settings for kedeputian_wilayah and kantor_cabang
        $setBpjs = Set_Bpjs::first();
        $kedeputianWilayah = $setBpjs->kedeputian_wilayah ?? config('rujukan.kedeputian_wilayah', 'KEDEPUTIAN WILAYAH IV');
        $kantorCabang = $setBpjs->kantor_cabang ?? config('rujukan.kantor_cabang', 'TIGARAKSA');

        // Calculate berlaku sampai (90 days from rujukan date)
        $berlakuSampai = null;
        if ($rujukan && $rujukan->tanggal_rujukan) {
            $berlakuSampai = date('Y-m-d', strtotime($rujukan->tanggal_rujukan.' +90 days'));
        }

        // Convert kelas_bpjs from Roman to Arabic (Kelas I -> 1, Kelas II -> 2, etc)
        $kelasBpjs = optional($pelayanan->pasien)->kelas_bpjs ?? '3';
        $kelasBpjs = $this->convertRomanToArabic($kelasBpjs);

        $data = [
            // Header BPJS Info
            'kedeputian_wilayah' => $kedeputianWilayah,
            'kantor_cabang' => $kantorCabang,

            // Rujukan Info
            'no_rujukan' => $detail->kode_sip ?? $pelayanan->kunjungan ?? $nomor_register,
            'fktp' => $fktp,
            'kabupaten_kota' => config('rujukan.kabupaten_kota', 'KABUPATEN TANGERANG'),

            // Patient Info
            'nama_pasien' => optional($pelayanan->pasien)->nama ?? '-',
            'nomor_rm' => $pelayanan->nomor_rm ?? '-',
            'tanggal_lahir' => optional($pelayanan->pasien)->tanggal_lahir ?? '-',
            'jenis_kelamin' => $jenisKelamin,
            'no_bpjs' => optional($pelayanan->pasien)->no_bpjs ?? '-',
            'status' => $kelasBpjs,

            // Referral Destination
            'subspesialis' => $subspesialisNama,
            'lokasi' => $lokasiNama,

            // Diagnosis & Treatment
            'diagnosa' => $diagnosa,
            'catatan' => $detail->alasanTacc ?? '',
            'telah_diberikan' => '',

            // Footer Info
            'tanggal_rujukan' => $rujukan->tanggal_rujukan ?? date('Y-m-d'),
            'tanggal_kunjungan' => $rujukan->tanggal_rujukan ?? date('Y-m-d'),
            'jadwal_praktek' => $detail->jam_buka ?? 'Sesuai jadwal praktek',
            'berlaku_sampai' => $berlakuSampai,
            'dokter_pengirim' => optional(optional($pelayanan->dokter)->namauser)->name ?? 'DOKTER',
        ];

        $pdf = Pdf::loadView('pdf.rujukan_single', $data)->setPaper('a4', 'landscape');
        $namaPasienClean = Str::slug($pelayanan->pasien->nama ?? 'pasien', '_');
        $tanggal = date('Y-m-d');

        return $pdf->stream('rujukan-single-'.$tanggal.'-'.$namaPasienClean.'.pdf');
    }

    /**
     * Helper: Convert Roman numeral to Arabic number
     * Kelas I -> 1, Kelas II -> 2, Kelas III -> 3
     */
    private function convertRomanToArabic($kelasBpjs)
    {
        if (empty($kelasBpjs)) {
            return '3'; // default
        }

        // Remove 'Kelas' and trim
        $roman = trim(str_replace(['Kelas', 'kelas', 'KELAS'], '', $kelasBpjs));

        // Map Roman to Arabic
        $map = [
            'I' => '1',
            'II' => '2',
            'III' => '3',
            'IV' => '4',
            'V' => '5',
        ];

        return $map[$roman] ?? $kelasBpjs; // fallback to original if not found
    }
}
