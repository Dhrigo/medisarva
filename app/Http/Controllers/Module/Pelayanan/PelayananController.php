<?php

namespace App\Http\Controllers\Module\Pelayanan;

use App\Http\Controllers\Controller;
use App\Models\Module\Pasien\Pasien_History;
use App\Models\Module\Pelayanan\Pelayanan;
use App\Models\Module\Pelayanan\Pelayanan_status;
use App\Models\Module\Pemdaftaran\Pendaftaran;
use App\Models\Module\SDM\Dokter;
use App\Models\Settings\Web_Setting;
use App\Services\PelayananStatusService;
use Carbon\Carbon;
use Exception;
use Illuminate\Database\QueryException as DatabaseQueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class PelayananController extends Controller
{
    /**
     * Hapus catatan dengan aman dari tabel yang mungkin tidak ada
     *
     * @param  string  $table
     * @param  array  $conditions
     * @return bool
     */
    private function hapusDariTabel($table, $conditions = [])
    {
        try {
            // Periksa apakah tabel ada terlebih dahulu
            if (! Schema::hasTable($table)) {
                return true; // Dianggap berhasil karena tidak ada yang perlu dihapus
            }

            // Jika tabel ada, lakukan penghapusan
            $query = DB::table($table);

            foreach ($conditions as $column => $value) {
                if (is_array($value)) {
                    $query->whereIn($column, $value);
                } else {
                    $query->where($column, $value);
                }
            }

            $query->delete();

            return true;
        } catch (DatabaseQueryException $e) {
            Log::error("Gagal menghapus dari tabel {$table}: ".$e->getMessage());

            return false; // Gagal tetapi tidak melempar exception
        } catch (Exception $e) {
            Log::error("Error tidak terduga saat menghapus dari tabel {$table}: ".$e->getMessage());

            return false; // Gagal tetapi tidak melempar exception
        }
    }

    /**
     * Display a listing of pelayanan data (general) with pagination
     */
    public function index(Request $request): InertiaResponse
    {
        Gate::authorize('pelayanan.view');

        try {
            $today = Carbon::today();
            $search = $request->input('search', '');
            $perPage = $request->input('per_page', 25);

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
            $pelayananData = $query->paginate($perPage);

            // Remove duplicates based on nomor_register within the current page
            $uniquePelayanan = collect($pelayananData->items())
                ->unique('nomor_register')
                ->values();

            // Build paginated response
            $paginatedData = [
                'data' => $uniquePelayanan,
                'current_page' => $pelayananData->currentPage(),
                'last_page' => $pelayananData->lastPage(),
                'per_page' => $pelayananData->perPage(),
                'total' => $pelayananData->total(),
            ];

            return Inertia::render('module/pelayanan/index', [
                'pelayananData' => $paginatedData,
                'pelayanan' => $uniquePelayanan->values()->all(),
                'filters' => [
                    'search' => $search,
                    'per_page' => $perPage,
                ],
            ]);
        } catch (Exception $e) {
            Log::error('Gagal memuat data pelayanan: '.$e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);

            return Inertia::render('module/pelayanan/index', [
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
     * Get dokter by poli for dropdown selection
     */
    public function getDokterByPoli(Request $request): JsonResponse
    {
        try {
            $poliId = $request->get('poli_id');
            $hari = $request->get('hari');

            $query = Dokter::with('namauser')
                ->where('poli_id', $poliId)
                ->where('aktif', 1);

            if (! empty($hari)) {
                $query->whereRaw('LOWER(hari) = ?', [strtolower($hari)]);
            }

            $dokters = $query->get();

            return response()->json($dokters);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil data dokter: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update dokter for a specific patient
     */
    public function updateDokter(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'nomor_register' => 'required|string',
                'dokter_id' => 'required|integer',
            ]);

            $pelayanan = Pelayanan::where('nomor_register', $validated['nomor_register'])->first();
            if (! $pelayanan) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data pelayanan tidak ditemukan',
                ], 404);
            }

            $pelayanan->update([
                'dokter_id' => $validated['dokter_id'],
                'user_update_id' => Auth::id() ?? 1,
                'user_update_name' => Auth::user()->name ?? 'System',
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Dokter berhasil diperbarui',
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memperbarui dokter: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Show SOAP Dokter page (redirects to SOAP Dokter Controller)
     */
    public function show(Request $request, $norawat): RedirectResponse
    {
        return redirect()->route('pelayanan.soap-dokter.show', $norawat);
    }

    /**
     * Edit SOAP Dokter page (redirects to SOAP Dokter Controller)
     */
    public function edit(Request $request, string $norawat): RedirectResponse
    {
        return redirect()->route('pelayanan.soap-dokter.edit', $norawat);
    }

    /**
     * Store SOAP Dokter data (redirects to SOAP Dokter Controller)
     */
    public function store(Request $request): RedirectResponse
    {
        return redirect()->route('pelayanan.soap-dokter.store');
    }

    /**
     * Update SOAP Dokter data (redirects to SOAP Dokter Controller)
     */
    public function update(Request $request, string $norawat): RedirectResponse
    {
        return redirect()->route('pelayanan.soap-dokter.update', $norawat);
    }

    /**
     * Batalkan pelayanan dan hapus data terkait
     *
     * @param  string  $norawat  Base64 encoded nomor register
     */
    public function batalPelayanan(Request $request, string $norawat): JsonResponse
    {
        try {
            // Decode base64 norawat
            $nomorRegister = base64_decode($norawat);

            if (! $nomorRegister) {
                return response()->json([
                    'success' => false,
                    'message' => 'Nomor register tidak valid',
                ], 400);
            }

            DB::beginTransaction();

            // 2. Hapus data terkait SOAP Dokter dengan cara yang lebih aman
            $soapDokterTable = 'pelayanan_soap_dokters'; // Default table name

            $soapDokterIds = DB::table($soapDokterTable)
                ->where('no_rawat', $nomorRegister)
                ->pluck('id')->toArray();

            if (! empty($soapDokterIds)) {
                // Hapus data terkait dengan cara yang aman
                $this->hapusDariTabel('pelayanan_soap_dokter_obats', ['soap_dokter_id' => $soapDokterIds]);
                $this->hapusDariTabel('pelayanan_soap_dokter_tindakans', ['soap_dokter_id' => $soapDokterIds]);
                $this->hapusDariTabel('pelayanan_soap_dokter_icds', ['soap_dokter_id' => $soapDokterIds]);
                $this->hapusDariTabel('pelayanan_soap_dokter_diets', ['soap_dokter_id' => $soapDokterIds]);

                // Hapus data SOAP dokter utama
                $this->hapusDariTabel($soapDokterTable, ['id' => $soapDokterIds]);
            }

            // 2b. Hapus data Soap Bidan (jika ada)
            $soapBidanTable = 'pelayanan_soap_bidans';
            if (Schema::hasTable($soapBidanTable)) {
                $soapBidanIds = DB::table($soapBidanTable)
                    ->where('no_rawat', $nomorRegister)
                    ->pluck('id')->toArray();

                if (! empty($soapBidanIds)) {
                    // Hapus data terkait Bidan
                    $this->hapusDariTabel('pelayanan_soap_bidan_obats', ['soap_bidan_id' => $soapBidanIds]);
                    $this->hapusDariTabel('pelayanan_soap_bidan_tindakans', ['soap_bidan_id' => $soapBidanIds]);
                    $this->hapusDariTabel('pelayanan_soap_bidan_icds', ['soap_bidan_id' => $soapBidanIds]);
                    $this->hapusDariTabel('pelayanan_soap_bidan_diets', ['soap_bidan_id' => $soapBidanIds]);

                    // Hapus data SOAP bidan utama
                    $this->hapusDariTabel($soapBidanTable, ['id' => $soapBidanIds]);
                }
            }

            // 3. Hapus data rujukan dan permintaan dengan cara yang aman
            if (class_exists('App\Models\Module\Pelayanan\PelayananRujukan')) {
                $this->hapusDariTabel('pelayanan_rujukans', ['nomor_register' => $nomorRegister]);
            }

            if (class_exists('App\Models\Module\Pelayanan\PelayananPermintaan')) {
                $this->hapusDariTabel('pelayanan_permintaans', ['nomor_register' => $nomorRegister]);
            }

            // 4. Hapus data SO Perawat dengan cara yang aman
            if (class_exists('App\Models\Module\Pelayanan\PelayananSoPerawat')) {
                $this->hapusDariTabel('pelayanan_so_perawats', ['nomor_register' => $nomorRegister]);
            }

            // 5. Hapus data pelayanan_status
            Pelayanan_status::where('nomor_register', $nomorRegister)->delete();

            // 6. Hapus data pelayanan
            Pelayanan::where('nomor_register', $nomorRegister)->delete();

            // 7. Jika ada relasi dengan pendaftaran, update juga statusnya dan simpan alasan batal
            // Note: Uncomment and adjust if Pendaftaran model is available
            // if (class_exists('App\Models\Module\Pendaftaran\Pendaftaran')) {
            //     $pendaftaran = \App\Models\Module\Pendaftaran\Pendaftaran::where('nomor_register', $nomorRegister)->first();
            //     if ($pendaftaran) {
            //         $pendaftaran->update([
            //             'status' => 'batal',
            //             'alasan_batal' => $request->input('alasan_batal'),
            //             'updated_at' => now()
            //         ]);
            //     }
            // }

            // 7. Hapus data pendaftaran
            $this->hapusDariTabel('pendaftarans', ['nomor_register' => $nomorRegister]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Data pelayanan berhasil dibatalkan dan dihapus',
            ]);
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Gagal membatalkan pelayanan: '.$e->getMessage(), [
                'nomor_register' => $nomorRegister ?? null,
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal membatalkan pelayanan: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get CPPT timeline data for a specific patient
     */
    public function getCpptTimeline(string $nomor_rm): JsonResponse
    {
        try {
            // Ambil history pasien berdasarkan no_rm
            $histories = Pasien_History::where('no_rm', $nomor_rm)
                ->orderBy('created_at', 'desc')
                ->get();

            $entries = [];

            // Optimasi: Ambil data pendukung sekaligus untuk menghindari N+1 query
            $noRawats = $histories->map(function ($h) {
                $history = $h->history ?? [];
                $data = $history['data'] ?? [];

                return $history['no_rawat'] ?? ($data['no_rawat'] ?? null);
            })->filter()->unique()->values();

            $pelayananMetas = Pelayanan::with(['dokter.namauser'])
                ->whereIn('nomor_register', $noRawats)
                ->get()
                ->keyBy('nomor_register');

            $defaultKlinikName = optional(Web_Setting::first())->nama;

            foreach ($histories as $hist) {
                $history = $hist->history ?? [];
                $type = $history['type'] ?? '';
                // Normalisasi type menjadi base_type dan action (tambah/edit)
                $baseType = $type;
                $actionType = null;
                if (str_contains($type, '_tambah')) {
                    $baseType = str_replace('_tambah', '', $type);
                    $actionType = 'tambah';
                } elseif (str_contains($type, '_edit')) {
                    $baseType = str_replace('_edit', '', $type);
                    $actionType = 'edit';
                }
                $data = $history['data'] ?? [];
                $noRawat = $history['no_rawat'] ?? ($data['no_rawat'] ?? null);

                // Ambil nama dokter & klinik jika tersimpan; fallback ke lookup Pelayanan
                $dokterName = $history['dokter_name'] ?? ($data['dokter_name'] ?? null);
                $perawatName = $history['perawat_name'] ?? ($data['perawat_name'] ?? null);
                $klinikName = $history['klinik_name'] ?? ($data['klinik_name'] ?? null);

                if ((! $dokterName || ! $klinikName) && ! empty($noRawat)) {
                    $pelayananMeta = $pelayananMetas->get($noRawat);
                    if ($pelayananMeta) {
                        if (! $dokterName) {
                            $dokterName = optional(optional($pelayananMeta->dokter)->namauser)->name
                                ?? (optional($pelayananMeta->dokter)->nama ?? null);
                        }
                        $klinikName = $klinikName ?? $defaultKlinikName;
                    }
                }

                $soapDetails = [];

                // Hanya bangun SOAP details untuk SOAP Dokter atau SO Perawat
                $tableData = $data['tableData'] ?? [];
                if (is_string($tableData)) {
                    $decoded = json_decode($tableData, true);
                    $tableData = is_array($decoded) ? $decoded : [];
                }

                if ($baseType === 'soap_dokter') {
                    $subjectiveParts = [];
                    if (! empty($data['anamnesa'])) {
                        $subjectiveParts[] = trim((string) $data['anamnesa']);
                    }
                    if (! empty($tableData['keluhanList']) && is_array($tableData['keluhanList'])) {
                        $keluhanText = "Daftar Keluhan:\n";
                        foreach ($tableData['keluhanList'] as $keluhan) {
                            $text = '- '.($keluhan['keluhan'] ?? '');
                            if (! empty($keluhan['durasi'])) {
                                $text .= ' ('.$keluhan['durasi'].')';
                            }
                            $keluhanText .= $text."\n";
                        }
                        $subjectiveParts[] = trim($keluhanText);
                    }
                    $soapDetails[] = [
                        'tipe_soap' => 'subjective',
                        'content' => ! empty($subjectiveParts) ? trim(implode("\n\n", $subjectiveParts)) : '-',
                    ];
                } elseif ($baseType === 'so_perawat') {
                    $subjectiveText = '-';
                    if (! empty($tableData['keluhanList']) && is_array($tableData['keluhanList'])) {
                        $keluhanText = "Daftar Keluhan:\n";
                        foreach ($tableData['keluhanList'] as $keluhan) {
                            $text = '- '.($keluhan['keluhan'] ?? '');
                            if (! empty($keluhan['durasi'])) {
                                $text .= ' ('.$keluhan['durasi'].')';
                            }
                            $keluhanText .= $text."\n";
                        }
                        $subjectiveText = trim($keluhanText);
                    }
                    $soapDetails[] = [
                        'tipe_soap' => 'subjective',
                        'content' => $subjectiveText,
                    ];
                }

                // Objective - hanya untuk SOAP
                if ($baseType === 'soap_dokter' || $baseType === 'so_perawat') {
                    $objectiveParts = [];
                    foreach (['tensi', 'suhu', 'nadi', 'rr', 'spo2', 'berat', 'tinggi', 'nilai_bmi', 'alergi'] as $key) {
                        if (! empty($data[$key])) {
                            switch ($key) {
                                case 'suhu':
                                    $objectiveParts[] = 'Suhu: '.$data[$key].'°C';
                                    break;
                                case 'nadi':
                                    $objectiveParts[] = 'Nadi: '.$data[$key].'/menit';
                                    break;
                                case 'rr':
                                    $objectiveParts[] = 'RR: '.$data[$key].'/menit';
                                    break;
                                case 'spo2':
                                    $objectiveParts[] = 'SpO2: '.$data[$key].'%';
                                    break;
                                case 'berat':
                                    $objectiveParts[] = 'Berat: '.$data[$key].' kg';
                                    break;
                                case 'tinggi':
                                    $objectiveParts[] = 'Tinggi: '.$data[$key].' cm';
                                    break;
                                case 'nilai_bmi':
                                    $objectiveParts[] = 'BMI: '.$data[$key];
                                    break;
                                case 'alergi':
                                    $objectiveParts[] = 'Alergi: '.$data[$key];
                                    break;
                                default:
                                    $objectiveParts[] = 'Tensi: '.$data[$key];
                            }
                        }
                    }

                    $objectiveExtra = '';
                    if (! empty($tableData['httItems']) && is_array($tableData['httItems'])) {
                        $httText = ($baseType === 'soap_dokter' ? 'HTT / Temuan Objektif:' : 'Tindakan Perawat (HTT):')."\n";
                        foreach ($tableData['httItems'] as $htt) {
                            $line = '- '.($htt['pemeriksaan'] ?? '');
                            if (! empty($htt['subPemeriksaan'])) {
                                $line .= ' - '.$htt['subPemeriksaan'];
                            }
                            if (! empty($htt['detail'])) {
                                $line .= ': '.$htt['detail'];
                            }
                            $httText .= $line."\n";
                        }
                        $objectiveExtra = trim($httText);
                    }

                    $objectiveContent = trim((! empty($objectiveParts) ? implode(', ', $objectiveParts) : '').(strlen($objectiveExtra) ? "\n".$objectiveExtra : ''));
                    $soapDetails[] = [
                        'tipe_soap' => 'objective',
                        'content' => $objectiveContent !== '' ? $objectiveContent : '-',
                    ];

                    // Assessment & Plan (only meaningful for SOAP Dokter)
                    $soapDetails[] = [
                        'tipe_soap' => 'assessment',
                        'content' => $baseType === 'soap_dokter' && ! empty($data['assesmen']) ? $data['assesmen'] : '-',
                    ];
                    $soapDetails[] = [
                        'tipe_soap' => 'plan',
                        'content' => $baseType === 'soap_dokter' && ! empty($data['plan']) ? $data['plan'] : '-',
                    ];
                }

                // Tentukan profesi untuk card
                // - soap_dokter => dokter
                // - so_perawat => perawat
                // - permintaan/rujukan => dokter (sesuai permintaan UI)
                $profesi = 'perawat';
                if ($baseType === 'soap_dokter' || $baseType === 'permintaan' || $baseType === 'rujukan') {
                    $profesi = 'dokter';
                }

                $entries[] = [
                    'id' => ($baseType === 'soap_dokter' ? 'soap_' : 'so_').($hist->id),
                    'nomor_register' => $noRawat,
                    'tanggal_waktu' => optional($hist->created_at)->toISOString(),
                    'profesi' => $profesi,
                    'aksi' => $actionType, // null, 'tambah', atau 'edit'
                    'nama_dokter' => $profesi === 'dokter' ? $dokterName : null,
                    'nama_perawat' => $profesi === 'perawat' ? $perawatName : null,
                    'nama_klinik' => $klinikName,
                    'catatan_tambahan' => null,
                    'soap_details' => $soapDetails,
                    // Sertakan payload history asli untuk rendering Assessment/Plan detail di frontend
                    'history' => $hist->history,
                ];
            }

            return response()->json([
                'success' => true,
                'entries' => $entries,
            ]);
        } catch (Exception $e) {
            Log::error('Gagal memuat catatan pemeriksaan: '.$e->getMessage(), [
                'nomor_rm' => $nomor_rm,
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal memuat catatan pemeriksaan: '.$e->getMessage(),
                'entries' => [],
            ], 500);
        }
    }

    /**
     * Update status pasien menjadi hadir (2) dan trigger voice
     */
    public function hadirPasien($norawat)
    {
        try {
            $nomorRegister = base64_decode($norawat);

            // Update status via service (triggers monitor update)
            app(PelayananStatusService::class)->tandaiDaftarHadir($nomorRegister);

            // Set cache "force_announce_antrian" for voice announcement
            $pendaftaran = Pendaftaran::where('nomor_register', $nomorRegister)->first();
            if ($pendaftaran) {
                // Key ini akan dibaca oleh Monitor_Controller untuk broadcast event SSE khusus voice
                cache()->put('force_announce_antrian', $pendaftaran->antrian, now()->addSeconds(10));

                // Juga trigger update umum agar status berubah di layar
                cache()->put('monitor_last_update', microtime(true), now()->addMinutes(30));
            }

            return response()->json([
                'success' => true,
                'message' => 'Pasien dipanggil (Hadir)',
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal update status hadir: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update status perawat sedang berjalan (1) dan trigger voice
     */
    public function hadirPerawat($norawat)
    {
        try {
            $nomorRegister = base64_decode($norawat);

            app(PelayananStatusService::class)->tandaiPerawatBerjalan($nomorRegister);

            $pendaftaran = Pendaftaran::where('nomor_register', $nomorRegister)->first();
            if ($pendaftaran) {
                cache()->put('force_announce_antrian', $pendaftaran->antrian, now()->addSeconds(10));
                cache()->put('monitor_last_update', microtime(true), now()->addMinutes(30));
            }

            return response()->json([
                'success' => true,
                'message' => 'Perawat memanggil pasien',
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memanggil pasien: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update status dokter sedang berjalan (1) dan trigger voice
     */
    public function hadirDokter($norawat)
    {
        try {
            $nomorRegister = base64_decode($norawat);

            app(PelayananStatusService::class)->tandaiDokterBerjalan($nomorRegister);

            $pendaftaran = Pendaftaran::where('nomor_register', $nomorRegister)->first();
            if ($pendaftaran) {
                cache()->put('force_announce_antrian', $pendaftaran->antrian, now()->addSeconds(10));
                cache()->put('monitor_last_update', microtime(true), now()->addMinutes(30));
            }

            return response()->json([
                'success' => true,
                'message' => 'Dokter memanggil pasien',
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memanggil pasien: '.$e->getMessage(),
            ], 500);
        }
    }
}
