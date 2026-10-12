<?php

namespace App\Http\Controllers\Module\Antrian;

use App\Http\Controllers\Controller;
use App\Models\Module\Master\Data\Umum\Loket;
use App\Models\Module\Master\Data\Umum\MonitorLoket;
use App\Models\Module\Pelayanan\Pelayanan_status;
use App\Models\Module\Pemdaftaran\Pendaftaran;
use App\Models\Settings\Web_Setting;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class Monitor_Controller extends Controller
{
    /**
     * Tampilkan interface monitor antrian untuk TV/Monitor (React TSX)
     */
    public function tampilkan_antrian()
    {
        // Ambil data settings dari web_settings
        $webSetting = Web_Setting::first();

        $settings = (object) [
            'nama' => $webSetting->nama ?? config('app.name', 'Klinik'),
            'alamat' => $webSetting->alamat ?? '',
            'video_id' => $this->extractYoutubeId($webSetting->video_youtube ?? ''),
        ];

        // Ambil data queue awal
        $initialQueueData = $this->getQueueData();

        return Inertia::render('module/antrian/loket_antrian', [
            'settings' => $settings,
            'initialQueueData' => $initialQueueData,
        ]);
    }

    /**
     * Ambil data antrian real-time untuk semua loket
     */
    /**
     * Ambil data antrian real-time untuk semua loket
     */
    public function ambil_data_antrian(Request $request)
    {
        try {
            // Ambil filter loket dari query parameter (optional, can be comma-separated)
            $loketFilter = $request->query('loket'); // e.g., '1' or '1,2'

            $result = $this->getQueueData($loketFilter);

            return response()->json($result);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Shared logic to get queue data
     */
    private function getQueueData($loketFilter = null)
    {
        // Use Global App Timezone (Asia/Jakarta)
        $tanggal = now()->format('Y-m-d');
        $loketIds = $loketFilter ? array_map('trim', explode(',', $loketFilter)) : [];

        // Removed 3-second cache wrapper to ensure real-time data when called

        // Query monitor monitor_lokets from database
        $query = MonitorLoket::with(['polis', 'poli']) // Eager load
            ->where('is_active', true)
            ->orderBy('urutan');

        // Filter by loket IDs if provided
        if (! empty($loketIds)) {
            $query->whereIn('id', $loketIds);
        }

        $monitor_lokets = $query->get();

        $resultData = [];
        foreach ($monitor_lokets as $monitor_loket) {
            // Get queue data based on loket category
            $sedang_dilayani = $this->ambil_antrian_berdasarkan_monitor_loket($monitor_loket, $tanggal);
            $total_hari_ini = $this->hitung_total_berdasarkan_monitor_loket($monitor_loket, $tanggal);

            // Format Poli Name (Multi)
            $poliNama = $monitor_loket->polis->isNotEmpty()
                ? $monitor_loket->polis->pluck('nama')->join(', ')
                : ($monitor_loket->poli->nama ?? '-');

            $resultData[] = [
                'loket_id' => $monitor_loket->id,
                'loket_nama' => $monitor_loket->nama,
                'loket_kategori' => $monitor_loket->kategori,
                'poli_nama' => $poliNama,
                'sedang_dilayani' => $sedang_dilayani,
                'total_hari_ini' => $total_hari_ini,
            ];
        }
        $data = $resultData;

        // Check if there's a force announce request
        // This must be OUTSIDE the cache to ensure instant reaction
        $forceAnnounceAntrian = cache()->get('force_announce_antrian');
        $forceAnnounceData = null;

        // Jika ada force announce, ambil data lengkap antrian
        if ($forceAnnounceAntrian) {
            $pendaftaran = Pendaftaran::with('pasien', 'pelayanan_statuses')
                ->where('antrian', $forceAnnounceAntrian)
                ->whereDate('tanggal_kujungan', $tanggal)
                ->first();

            if ($pendaftaran && $pendaftaran->pelayanan_statuses) {
                $ps = $pendaftaran->pelayanan_statuses;

                // Tentukan kategori announcement berdasarkan status dengan prioritas yang benar
                $announceKategori = 'pendaftaran'; // Default
                $loketKey = 'A';
                $tujuan = 'loket pendaftaran';

                // DEBUG: Log status pasien
                \Log::info('Announcement Debug', [
                    'antrian' => $pendaftaran->antrian,
                    'status_daftar' => $ps->status_daftar,
                    'status_perawat' => $ps->status_perawat,
                    'status_dokter' => $ps->status_dokter,
                    'status_bidan' => $ps->status_bidan,
                ]);

                // Cek Dokter/Bidan dulu (Highest Priority)
                if ($ps->status_dokter >= 1 || $ps->status_bidan >= 1) {
                    $announceKategori = 'dokter';
                    $loketKey = 'C';
                    $tujuan = 'ruang pemeriksaan';
                }
                // Jika bukan Dokter, cek Perawat
                elseif ($ps->status_perawat >= 1 && $ps->status_perawat <= 2) {
                    $announceKategori = 'perawat';
                    $loketKey = 'B';
                    $tujuan = 'ruang pemeriksaan';
                }

                \Log::info('Announcement Category Determined', [
                    'kategori' => $announceKategori,
                    'loket_key' => $loketKey,
                ]);

                // Only include force_announce_data if it matches the category of lokets being displayed
                $shouldAnnounce = false;

                // If no filter is applied (viewing all monitors), show announcement on all
                if (empty($loketIds)) {
                    $shouldAnnounce = true;
                    \Log::info('No loket filter - showing on all monitors');
                } else {
                    // Check if any of the filtered lokets match the announcement category
                    foreach ($monitor_lokets as $loket) {
                        \Log::info('Checking loket', [
                            'loket_id' => $loket->id,
                            'loket_kategori' => $loket->kategori,
                            'announce_kategori' => $announceKategori,
                            'match' => strtolower($loket->kategori) === $announceKategori,
                        ]);

                        if (strtolower($loket->kategori) === $announceKategori) {
                            $shouldAnnounce = true;
                            break;
                        }
                    }
                }

                \Log::info('Should Announce?', ['should_announce' => $shouldAnnounce]);

                if ($shouldAnnounce) {
                    $forceAnnounceData = [
                        'antrian' => $pendaftaran->antrian,
                        'loket_key' => $loketKey,
                        'tujuan' => $tujuan,
                        'nama_pasien' => $pendaftaran->pasien->nama ?? '',
                        'kategori' => $announceKategori,
                    ];
                }
            }

            // Clear cache after reading
            cache()->forget('force_announce_antrian');
        }

        return [
            'success' => true,
            'data' => $data,
            'force_announce_data' => $forceAnnounceData,
            'timestamp' => now()->format('H:i:s'),
            'tanggal' => now()->format('d F Y'),
        ];
    }

    // stream_antrian removed (switched to polling)

    /**
     * Trigger panggil ulang untuk antrian tertentu
     */
    public function panggil_ulang(Request $request)
    {
        try {
            $nomorRegister = $request->input('nomor_register');

            if (! $nomorRegister) {
                return response()->json([
                    'success' => false,
                    'message' => 'Nomor register tidak ditemukan',
                ], 400);
            }

            // Ambil data pendaftaran
            $pendaftaran = Pendaftaran::with('pasien', 'pelayanan_statuses')
                ->where('nomor_register', $nomorRegister)
                ->first();

            if (! $pendaftaran) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data pendaftaran tidak ditemukan',
                ], 404);
            }

            // Simpan ke cache untuk di-pickup oleh endpoint /data
            // Cache akan expire setelah 5 detik
            cache()->put('force_announce_antrian', $pendaftaran->antrian, now()->addSeconds(5));

            return response()->json([
                'success' => true,
                'message' => 'Panggil ulang berhasil',
                'data' => [
                    'antrian' => $pendaftaran->antrian,
                    'nama_pasien' => $pendaftaran->pasien->nama ?? '',
                    'nomor_register' => $pendaftaran->nomor_register,
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Tampilkan monitor display yang disegmentasi per kategori
     * URL: /monitor/{category} dimana category = pendaftaran|perawat|dokter
     */
    public function monitorByCategory(string $category)
    {
        // Validate category
        if (! in_array($category, ['pendaftaran', 'perawat', 'dokter'])) {
            abort(404, 'Kategori monitor tidak ditemukan');
        }

        // Get active lokets for this category from database
        $lokets = MonitorLoket::active()
            ->kategori($category)
            ->orderBy('urutan')
            ->get();

        if ($lokets->isEmpty()) {
            abort(404, 'Tidak ada loket aktif untuk kategori ini. Silakan konfigurasi di menu Pengaturan Loket.');
        }

        // Get loket IDs for frontend filter (Using ID is safer than name to avoid collision)
        $loketIds = $lokets->pluck('id')->toArray();
        $loketFilter = implode(',', $loketIds);

        // Ambil data settings
        $webSetting = Web_Setting::first();

        $settings = (object) [
            'nama' => $webSetting->nama ?? config('app.name', 'Klinik'),
            'alamat' => $webSetting->alamat ?? '',
            'video_id' => $this->extractYoutubeId($webSetting->video_youtube ?? ''),
        ];

        // Label mapping
        $labelMap = [
            'pendaftaran' => 'monitor pendaftaran',
            'perawat' => 'monitor perawat',
            'dokter' => 'monitor dokter/bidan',
        ];

        // Get initial queue data
        $initialQueueData = $this->getQueueData($loketFilter);

        return Inertia::render('module/antrian/monitor', [
            'settings' => $settings,
            'category' => $category,
            'category_label' => $labelMap[$category],
            'loket_filter' => $loketFilter, // Pass IDs string "1,2" for query param
            'initialQueueData' => $initialQueueData,
        ]);
    }

    /**
     * Ambil antrian berdasarkan loket tampilan (A, B, C)
     */
    private function ambil_antrian_berdasarkan_loket_tampilan($loket_nama, $tanggal)
    {
        if ($loket_nama === 'A') {
            // Loket A: status_daftar = 1 atau 2 (terdaftar/sedang dilayani di pendaftaran)
            // Prioritas: status_daftar = 2 dulu (sedang dilayani), baru status_daftar = 1
            $antrian = Pendaftaran::with('pasien', 'pelayanan_statuses')
                ->whereDate('tanggal_kujungan', $tanggal)
                ->whereHas('pelayanan_statuses', function ($q) {
                    $q->whereIn('status_daftar', [1, 2]);
                })
                ->orderByRaw('CASE WHEN (SELECT status_daftar FROM pelayanan_statuses WHERE pelayanan_statuses.nomor_register = pendaftarans.nomor_register) = 2 THEN 0 ELSE 1 END')
                ->orderBy('created_at', 'asc')
                ->first();
        } elseif ($loket_nama === 'B') {
            // Loket B: status_perawat = 1 atau 2 (sedang/edit di perawat)
            $antrian = Pendaftaran::with('pasien', 'pelayanan_statuses')
                ->whereDate('tanggal_kujungan', $tanggal)
                ->whereHas('pelayanan_statuses', function ($q) {
                    $q->whereIn('status_perawat', [1, 2]);
                })
                ->orderBy('updated_at', 'desc')
                ->first();
        } elseif ($loket_nama === 'C') {
            // Loket C: status_dokter = 1/2 atau status_bidan = 1/2 (sedang/edit di dokter/bidan)
            $antrian = Pendaftaran::with('pasien', 'pelayanan_statuses')
                ->whereDate('tanggal_kujungan', $tanggal)
                ->whereHas('pelayanan_statuses', function ($q) {
                    $q->where(function ($subQ) {
                        $subQ->whereIn('status_dokter', [1, 2])
                            ->orWhereIn('status_bidan', [1, 2]);
                    });
                })
                ->orderBy('updated_at', 'desc')
                ->first();
        } else {
            return null;
        }

        if ($antrian) {
            return [
                'antrian' => $antrian->antrian,
                'nama_pasien' => $antrian->pasien->nama ?? '',
                'created_at' => $antrian->pelayanan_statuses->updated_at ?? $antrian->updated_at,
            ];
        }

        return null;
    }

    /**
     * Hitung total antrian berdasarkan loket tampilan
     */
    private function hitung_total_berdasarkan_loket_tampilan($loket_nama, $tanggal)
    {
        if ($loket_nama === 'A') {
            // Total yang pernah di pendaftaran hari ini
            return Pendaftaran::whereDate('tanggal_kujungan', $tanggal)
                ->whereHas('pelayanan_statuses', function ($q) {
                    $q->where('status_daftar', '>=', 2);
                })
                ->count();
        } elseif ($loket_nama === 'B') {
            // Total yang pernah di perawat hari ini
            return Pendaftaran::whereDate('tanggal_kujungan', $tanggal)
                ->whereHas('pelayanan_statuses', function ($q) {
                    $q->where('status_perawat', '>=', 1);
                })
                ->count();
        } elseif ($loket_nama === 'C') {
            // Total yang pernah di dokter/bidan hari ini
            return Pendaftaran::whereDate('tanggal_kujungan', $tanggal)
                ->whereHas('pelayanan_statuses', function ($q) {
                    $q->where(function ($subQ) {
                        $subQ->where('status_dokter', '>=', 1)
                            ->orWhere('status_bidan', '>=', 1);
                    });
                })
                ->count();
        }

        return 0;
    }

    /**
     * Eagerly distribute unassigned patients to available lokets
     */
    /**
     * Eagerly distribute unassigned patients to available lokets
     */
    private function distributeUnassignedPatients($monitor_loket, $tanggal)
    {
        $kategori = $monitor_loket->kategori;
        $assignedPoliIds = $monitor_loket->polis->pluck('id')->toArray();

        $loketQuery = MonitorLoket::active()->kategori($kategori);

        if (! empty($assignedPoliIds)) {
            $loketQuery->whereHas('polis', function ($q) use ($assignedPoliIds) {
                $q->whereIn('polis.id', $assignedPoliIds);
            });
        } elseif ($monitor_loket->poli_id) {
            $loketQuery->where('poli_id', $monitor_loket->poli_id);
        }

        if ($kategori === 'dokter' && $monitor_loket->dokter_id) {
            $loketQuery->where('dokter_id', $monitor_loket->dokter_id);
        }

        $availableLokets = $loketQuery->orderBy('urutan')->get();

        if ($availableLokets->isEmpty()) {
            return;
        }

        $unassignedQuery = Pendaftaran::with('pasien', 'pelayanan_statuses')
            ->whereDate('pendaftarans.tanggal_kujungan', $tanggal)
            ->whereDoesntHave('loketAssignments', function ($q) use ($kategori) {
                // BUGFIX: Hanya cek assignment di kategori yang SAMA.
                // Pasien boleh punya assignment di Pendaftaran (Status 2) DAN Perawat (Status 1) secara bersamaan.
                $q->whereIn('loket_assignments.status', [1, 2])
                    ->whereHas('monitorLoket', function ($mq) use ($kategori) {
                        $mq->where('kategori', $kategori);
                    });
            });

        if ($kategori === 'pendaftaran') {
            $unassignedQuery->whereHas('pelayanan_statuses', function ($q) {
                $q->where('status_daftar', 1);
            });
        } elseif ($kategori === 'perawat') {
            $unassignedQuery->whereHas('pelayanan_statuses', function ($q) {
                $q->where('status_perawat', 1);
            });
        } elseif ($kategori === 'dokter') {
            $unassignedQuery->whereHas('pelayanan_statuses', function ($q) {
                $q->where(function ($subQ) {
                    $subQ->where('status_dokter', 1)->orWhere('status_bidan', 1);
                });
            });
        }

        // Filter Poli (Apply ONLY if NOT doctor category)
        if ($kategori !== 'dokter') {
            if (! empty($assignedPoliIds)) {
                $unassignedQuery->whereIn('poli_id', $assignedPoliIds);
            } elseif ($monitor_loket->poli_id) {
                $unassignedQuery->where('poli_id', $monitor_loket->poli_id);
            }
        }

        if ($kategori === 'dokter' && $monitor_loket->dokter_id) {
            $unassignedQuery->where('dokter_id', $monitor_loket->dokter_id);
        }

        $unassignedPatients = $unassignedQuery->orderBy('pendaftarans.created_at', 'asc')->get();

        if ($unassignedPatients->isEmpty()) {
            return;
        }

        if ($unassignedPatients->isEmpty()) {
            return;
        }

        // Pre-fetch Assignments with Pendaftaran to avoid N+1 and ensure logic correctness
        $activeAssignments = \App\Models\Module\Antrian\LoketAssignment::with('pendaftaran')
            ->whereIn('monitor_loket_id', $availableLokets->pluck('id'))
            ->whereIn('status', [1, 2])
            ->get()
            ->keyBy('monitor_loket_id');

        foreach ($unassignedPatients as $patient) {
            $candidateLoket = null;
            $assignmentToReplace = null;
            // Kita gunakan timestamp integer saja untuk perbandingan agar mudah
            $oldestTimestamp = PHP_INT_MAX;

            // Tentukan timestamp yang digunakan untuk comparison (Created Time vs Arrival Time)
            $patientTime = $kategori === 'pendaftaran'
                ? $patient->created_at->timestamp
                : $patient->pelayanan_statuses->updated_at->timestamp;

            foreach ($availableLokets as $loket) {
                $existing = $activeAssignments->get($loket->id);

                if (! $existing) {
                    $candidateLoket = $loket;
                    $assignmentToReplace = null;
                    break;
                }

                if ($existing->status == 1 && $existing->pendaftaran) {
                    // Determine Existing Patient Time
                    $existingTime = $kategori === 'pendaftaran'
                       ? $existing->pendaftaran->created_at->timestamp
                       : ($existing->pendaftaran->pelayanan_statuses->updated_at->timestamp ?? 0);

                    // Logic: Replace ONLY if Candidate is NEWER (Larger Timestamp)
                    if ($patientTime > $existingTime) {
                        // Find victim with SMALLEST timestamp (Oldest) among candidates
                        if ($existingTime < $oldestTimestamp) {
                            $oldestTimestamp = $existingTime;
                            $candidateLoket = $loket;
                            $assignmentToReplace = $existing;
                        }
                    }
                }
            }

            if ($candidateLoket) {
                if ($assignmentToReplace) {
                    $assignmentToReplace->update(['status' => 4]);
                    $activeAssignments->forget($candidateLoket->id);
                }

                $newAssignment = \App\Models\Module\Antrian\LoketAssignment::create([
                    'nomor_register' => $patient->nomor_register,
                    'monitor_loket_id' => $candidateLoket->id,
                    'status' => 1,
                    'assigned_at' => now(),
                ]);

                $newAssignment->setRelation('pendaftaran', $patient);
                $activeAssignments->put($candidateLoket->id, $newAssignment);
            }
        }
    }

    /**
     * Cleanup stale assignments that have moved to next stage or finished current stage
     */
    private function cleanupStaleAssignments($monitor_loket)
    {
        $assignments = \App\Models\Module\Antrian\LoketAssignment::where('monitor_loket_id', $monitor_loket->id)
            ->whereIn('status', [1, 2])
            ->get();

        foreach ($assignments as $assignment) {
            $ps = \App\Models\Module\Pelayanan\Pelayanan_status::where('nomor_register', $assignment->nomor_register)->first();
            if (! $ps) {
                continue;
            }

            $shouldInvalidate = false;

            if ($monitor_loket->kategori === 'pendaftaran') {
                // Invalid jika status sudah selesai (bukan 1/2)
                if (! in_array($ps->status_daftar, [1, 2])) {
                    $shouldInvalidate = true;
                }

                // UPDATE: Hanya invalidate jika Perawat SUDAH MELAYANI (2+).
                // Jika Perawat masih Menunggu (1), biarkan Pendaftaran tetap 'Serving'.
                if ($ps->status_perawat >= 2) {
                    $shouldInvalidate = true;
                }
            } elseif ($monitor_loket->kategori === 'perawat') {
                // Invalid jika status sudah selesai
                if (! in_array($ps->status_perawat, [1, 2])) {
                    $shouldInvalidate = true;
                }

                // UPDATE: Hanya invalidate jika Dokter SUDAH MELAYANI (2+).
                if ($ps->status_dokter >= 2 || $ps->status_bidan >= 2) {
                    $shouldInvalidate = true;
                }
            } elseif ($monitor_loket->kategori === 'dokter') {
                // Invalid jika status bukan 1/2
                $isActive = in_array($ps->status_dokter, [1, 2]) || in_array($ps->status_bidan, [1, 2]);
                if (! $isActive) {
                    $shouldInvalidate = true;
                }
            }

            if ($shouldInvalidate) {
                $assignment->update(['status' => 3]);
            }
        }
    }

    /**
     * Ambil antrian berdasarkan monitor loket (Universal Eager Assignment)
     */
    private function ambil_antrian_berdasarkan_monitor_loket($monitor_loket, $tanggal)
    {
        // 0. Cleanup stale assignments first
        $this->cleanupStaleAssignments($monitor_loket);

        $kategori = $monitor_loket->kategori;
        $antrian = null;

        if ($kategori === 'pendaftaran' || $kategori === 'perawat' || $kategori === 'dokter') {
            $this->distributeUnassignedPatients($monitor_loket, $tanggal);

            $assignment = \App\Models\Module\Antrian\LoketAssignment::where('monitor_loket_id', $monitor_loket->id)
                ->whereIn('status', [1, 2])
                ->first();

            if ($assignment) {
                $antrian = Pendaftaran::with('pasien', 'pelayanan_statuses')
                    ->where('nomor_register', $assignment->nomor_register)
                    ->first();
            }
        } else {
            return null;
        }

        if (! $antrian || ! $antrian->pelayanan_statuses) {
            return null;
        }

        return [
            'antrian' => $antrian->antrian,
            'nama_pasien' => $antrian->pasien->nama ?? 'Unknown',
            'created_at' => $antrian->created_at->format('Y-m-d H:i:s'),
        ];
    }

    // ... (This tool call works by replacing chunks. I will apply the panggil_antrian changes in a separate chunk in the same call if possible, or separate calls? Tool definition says "single contiguous block". So I must make 2 calls or use proper MultiReplace. But I am forced to use replace_file_content for single block. I will do panggil_antrian in next step.)

    /**
     * DEPRECATED: Old Logic
     * Ambil antrian berdasarkan monitor loket (dynamic, using kategori and poli_id)
     */
    private function ambil_antrian_berdasarkan_monitor_loket_OLD($monitor_loket, $tanggal)
    {
        $kategori = $monitor_loket->kategori;

        if ($kategori === 'pendaftaran') {
            // Pendaftaran: status_daftar = 1 atau 2, FILTERED BY POLI
            $query = Pendaftaran::with('pasien', 'pelayanan_statuses')
                ->whereDate('pendaftarans.tanggal_kujungan', $tanggal)
                ->whereHas('pelayanan_statuses', function ($q) {
                    $q->whereIn('status_daftar', [1, 2]);
                });

            // CRITICAL: Filter by connected polis if any
            $assignedPoliIds = $monitor_loket->polis->pluck('id')->toArray();

            if (! empty($assignedPoliIds)) {
                $query->whereIn('poli_id', $assignedPoliIds);
            } elseif ($monitor_loket->poli_id) {
                // Fallback legacy
                $query->where('poli_id', $monitor_loket->poli_id);
            }

            // NEW LOGIC: Eager Round-Robin Assignment
            // 1. Distribute ANY unassigned patients to available lokets
            $this->distributeUnassignedPatients($monitor_loket, $tanggal);

            // 2. Fetch assignment for THIS loket
            $assignment = \App\Models\Module\Antrian\LoketAssignment::where('monitor_loket_id', $monitor_loket->id)
                ->whereIn('status', [1, 2]) // 1=menunggu, 2=sedang dilayani
                ->first();

            if ($assignment) {
                // Get patient data from assignment
                $antrian = Pendaftaran::with('pasien', 'pelayanan_statuses')
                    ->where('nomor_register', $assignment->nomor_register)
                    ->first();
            } else {
                $antrian = null;
            }
        } elseif ($kategori === 'perawat') {
            // Perawat: status_perawat = 1 atau 2
            $query = Pendaftaran::with('pasien', 'pelayanan_statuses')
                ->whereDate('pendaftarans.tanggal_kujungan', $tanggal)
                ->whereHas('pelayanan_statuses', function ($q) {
                    $q->whereIn('status_perawat', [1, 2]);
                });

            // CRITICAL: Filter by connected polis if any (Same as Pendaftaran)
            $assignedPoliIds = $monitor_loket->polis->pluck('id')->toArray();

            if (! empty($assignedPoliIds)) {
                $query->whereIn('poli_id', $assignedPoliIds);
            } elseif ($monitor_loket->poli_id) {
                $query->where('poli_id', $monitor_loket->poli_id);
            }

            // Same logic as Pendaftaran: only show assigned patients
            $querySedangDilayani = clone $query;
            $candidates = $querySedangDilayani
                ->whereHas('pelayanan_statuses', function ($q) {
                    $q->where('status_perawat', 1);
                })
                ->orderBy('updated_at', 'desc')
                ->get();

            $found = null;
            foreach ($candidates as $cand) {
                $cacheKey = 'loket_serving_'.$cand->nomor_register;
                $assignedLoketId = \Illuminate\Support\Facades\Cache::get($cacheKey);
                if ($assignedLoketId) {
                    $loketMaster = \App\Models\Module\Master\Data\Umum\Loket::find($assignedLoketId);
                    if ($loketMaster && (stripos($loketMaster->nama, $monitor_loket->nama) !== false || $loketMaster->nama == $monitor_loket->nama)) {
                        $found = $cand;
                        break;
                    }
                }
            }

            if ($found) {
                $antrian = $found;
            } else {
                // Distribute waiting patients using loket position
                $assignedPoliIds = $monitor_loket->polis->pluck('id')->toArray();

                $samePolicyLoketsQuery = MonitorLoket::active()->kategori('perawat');

                if (! empty($assignedPoliIds)) {
                    $samePolicyLoketsQuery->whereHas('polis', function ($q) use ($assignedPoliIds) {
                        $q->whereIn('polis.id', $assignedPoliIds);
                    });
                } elseif ($monitor_loket->poli_id) {
                    $samePolicyLoketsQuery->where('poli_id', $monitor_loket->poli_id);
                }

                $samePoliLokets = $samePolicyLoketsQuery->orderBy('urutan')->get();

                $loketIndex = 0;
                foreach ($samePoliLokets as $idx => $loket) {
                    if ($loket->id == $monitor_loket->id) {
                        $loketIndex = $idx;
                        break;
                    }
                }

                $antrian = $query->clone()
                    ->whereHas('pelayanan_statuses', function ($q) {
                        $q->where('status_perawat', 1);
                    })
                    ->orderBy('updated_at', 'desc')
                    ->skip($loketIndex)
                    ->first();
            }

        } elseif ($kategori === 'dokter') {
            // Dokter: status_dokter = 1/2 atau status_bidan = 1/2
            // Filter berdasarkan dokter_id yang di-assign ke loket
            $query = Pendaftaran::with('pasien', 'pelayanan_statuses')
                ->whereDate('pendaftarans.tanggal_kujungan', $tanggal)
                ->whereHas('pelayanan_statuses', function ($q) {
                    $q->where(function ($subQ) {
                        $subQ->whereIn('status_dokter', [1, 2])
                            ->orWhereIn('status_bidan', [1, 2]);
                    });
                });

            // CRITICAL: Filter by connected polis if any (Same as Pendaftaran/Perawat)
            $assignedPoliIds = $monitor_loket->polis->pluck('id')->toArray();

            if (! empty($assignedPoliIds)) {
                $query->whereIn('poli_id', $assignedPoliIds);
            } elseif ($monitor_loket->poli_id) {
                $query->where('poli_id', $monitor_loket->poli_id);
            }

            // CRITICAL: Filter by dokter_id (ruangan assignment)
            if ($monitor_loket->dokter_id) {
                $query->where('dokter_id', $monitor_loket->dokter_id);
            }

            // NEW LOGIC: Eager Round-Robin Assignment for Dokter
            // 1. Distribute ANY unassigned patients to available lokets
            $this->distributeUnassignedPatients($monitor_loket, $tanggal);

            // 2. Fetch assignment for THIS loket
            $assignment = \App\Models\Module\Antrian\LoketAssignment::where('monitor_loket_id', $monitor_loket->id)
                ->whereIn('status', [1, 2])
                ->first();

            if ($assignment) {
                $antrian = Pendaftaran::with('pasien', 'pelayanan_statuses')
                    ->where('nomor_register', $assignment->nomor_register)
                    ->first();
            } else {
                $antrian = null;
            }

        } else {
            return null;
        }

        if (! $antrian || ! $antrian->pelayanan_statuses) {
            return null;
        }

        return [
            'antrian' => $antrian->antrian,
            'nama_pasien' => $antrian->pasien->nama ?? 'Unknown',
            'created_at' => $antrian->created_at->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * Hitung total antrian berdasarkan monitor loket
     */
    private function hitung_total_berdasarkan_monitor_loket($monitor_loket, $tanggal)
    {
        $kategori = $monitor_loket->kategori;

        if ($kategori === 'pendaftaran') {
            // Total yang pernah terdaftar hari ini, FILTERED BY POLI
            $query = Pendaftaran::whereDate('tanggal_kujungan', $tanggal)
                ->whereHas('pelayanan_statuses', function ($q) {
                    $q->where('status_daftar', '>=', 1);
                });

            // Filter by poli if specified (support multi-poli)
            $assignedPoliIds = $monitor_loket->polis->pluck('id')->toArray();

            if (! empty($assignedPoliIds)) {
                $query->whereIn('poli_id', $assignedPoliIds);
            } elseif ($monitor_loket->poli_id) {
                // Fallback legacy
                $query->where('poli_id', $monitor_loket->poli_id);
            }

            return $query->count();
        } elseif ($kategori === 'perawat') {
            // Total yang pernah di perawat hari ini
            return Pendaftaran::whereDate('tanggal_kujungan', $tanggal)
                ->whereHas('pelayanan_statuses', function ($q) {
                    $q->where('status_perawat', '>=', 1);
                })
                ->count();
        } elseif ($kategori === 'dokter') {
            // Total yang pernah di dokter/bidan hari ini
            $query = Pendaftaran::whereDate('tanggal_kujungan', $tanggal)
                ->whereHas('pelayanan_statuses', function ($q) {
                    $q->where(function ($subQ) {
                        $subQ->where('status_dokter', '>=', 1)
                            ->orWhere('status_bidan', '>=', 1);
                    });
                });

            // Filter by dokter_id (ruangan assignment)
            if ($monitor_loket->dokter_id) {
                $query->where('dokter_id', $monitor_loket->dokter_id);
            }

            return $query->count();
        }

        return 0;
    }

    /**
     * Ambil statistik antrian untuk dashboard
     */
    public function ambil_statistik_antrian()
    {
        try {
            $hari_ini = now()->toDateString();

            $statistik = [
                'total_terdaftar' => Pendaftaran::whereDate('tanggal_kujungan', $hari_ini)->count(),
                'menunggu_pendaftaran' => $this->hitung_menunggu_pendaftaran($hari_ini),
                'dengan_perawat' => $this->hitung_dengan_perawat($hari_ini),
                'dengan_dokter' => $this->hitung_dengan_dokter($hari_ini),
                'selesai' => $this->hitung_selesai($hari_ini),
                'rata_rata_waktu_tunggu' => $this->hitung_rata_rata_waktu_tunggu($hari_ini),
            ];

            return response()->json([
                'success' => true,
                'data' => $statistik,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error mengambil statistik: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Reset nomor antrian harian (dipanggil pada tengah malam)
     */
    public function reset_antrian_harian()
    {
        try {
            $hari_ini = now()->toDateString();
            
            return response()->json([
                'success' => true,
                'message' => 'Reset antrian harian selesai',
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error mereset antrian: '.$e->getMessage(),
            ], 500);
        }
    }

    // Private helper methods dengan penamaan Indonesia

    private function ambil_antrian_sedang_dilayani($loket_id, $tanggal)
    {
        // Ambil antrian yang sedang dilayani berdasarkan loket dan tahap
        $loket = Loket::find($loket_id);

        if (! $loket) {
            return null;
        }

        // Untuk loket pendaftaran (biasanya loket A)
        if (stripos($loket->nama, 'A') !== false || stripos($loket->nama, 'pendaftaran') !== false) {
            // Cari antrian yang sedang dilayani di pendaftaran (status_daftar = 2)
            $antrian = Pendaftaran::with('pasien', 'pelayanan_statuses')
                ->whereDate('tanggal_kujungan', $tanggal)
                ->whereHas('pelayanan_statuses', function ($q) {
                    $q->where('status_daftar', 2); // Sedang dilayani di pendaftaran
                })
                ->orderBy('updated_at', 'desc')
                ->first();

            if ($antrian) {
                return [
                    'antrian' => $antrian->antrian,
                    'nama_pasien' => $antrian->pasien->nama ?? '',
                    'created_at' => $antrian->pelayanan_statuses->updated_at ?? $antrian->updated_at,
                ];
            }

            return null;
        }

        // Untuk loket perawat (Loket B)
        // Menampilkan SEMUA antrian (A-xxx, K-xxx) yang sedang dengan perawat
        if (stripos($loket->nama, 'B') !== false || stripos($loket->nama, 'perawat') !== false) {
            // Cari antrian yang sedang dengan perawat (status_perawat = 1 atau 2)
            $antrian = Pendaftaran::with('pasien', 'pelayanan_statuses')
                ->whereDate('tanggal_kujungan', $tanggal)
                ->whereHas('pelayanan_statuses', function ($q) {
                    $q->whereIn('status_perawat', [1, 2]); // 1 = sedang dilayani, 2 = edit pemeriksaan
                })
                ->orderBy('updated_at', 'desc')
                ->first();
            
            if ($antrian) {
                return [
                    'antrian' => $antrian->antrian,
                    'nama_pasien' => $antrian->pasien->nama ?? '',
                    'created_at' => $antrian->pelayanan_statuses->updated_at ?? $antrian->updated_at,
                ];
            }

            return null;
        }

        // Untuk loket dokter/bidan (biasanya loket C)
        // Loket C menampilkan dokter (status_dokter = 1/2) DAN bidan (status_bidan = 1/2)
        $query = Pendaftaran::with('pasien', 'pelayanan_statuses')
            ->whereDate('tanggal_kujungan', $tanggal)
            ->whereHas('pelayanan_statuses', function ($q) {
                $q->where(function ($subQ) {
                    $subQ->whereIn('status_dokter', [1, 2])  // 1 = sedang dilayani, 2 = edit pemeriksaan
                        ->orWhereIn('status_bidan', [1, 2]); // 1 = sedang dilayani, 2 = edit pemeriksaan
                });
            });

        // Filter berdasarkan poli jika loket memiliki poli_id
        if ($loket->poli_id) {
            $query->where('poli_id', $loket->poli_id);
        }

        $antrian = $query->orderBy('updated_at', 'desc')->first();

        if ($antrian) {
            return [
                'antrian' => $antrian->antrian,
                'nama_pasien' => $antrian->pasien->nama ?? '',
                'created_at' => $antrian->pelayanan_statuses->updated_at ?? $antrian->updated_at,
            ];
        }

        return null;
    }

    private function ambil_antrian_menunggu($loket_id, $tanggal)
    {
        $loket = Loket::find($loket_id);

        if (! $loket) {
            return collect();
        }

        // Untuk loket pendaftaran
        if (stripos($loket->nama, 'A') !== false || stripos($loket->nama, 'pendaftaran') !== false) {
            return Pendaftaran::with('pasien')
                ->whereDate('tanggal_kujungan', $tanggal)
                ->whereHas('status', function ($q) {
                    $q->where('status_panggil', 0)
                        ->where('status_pendaftaran', 1); // Terdaftar tapi belum dipanggil
                })
                ->orderBy('created_at')
                ->take(5)
                ->get();
        }

        // Untuk loket perawat
        if (stripos($loket->nama, 'B') !== false || stripos($loket->nama, 'perawat') !== false) {
            return Pendaftaran::with('pasien')
                ->whereDate('tanggal_kujungan', $tanggal)
                ->whereHas('status', function ($q) {
                    $q->where('status_panggil', 1); // Dipanggil dari pendaftaran
                })
                ->whereDoesntHave('pelayanan_statuses', function ($q) {
                    $q->where('status_perawat', '>', 0);
                })
                ->orderBy('created_at')
                ->take(5)
                ->get();
        }

        // Untuk loket dokter
        return Pendaftaran::with('pasien')
            ->whereDate('tanggal_kujungan', $tanggal)
            ->where('poli_id', $loket->poli_id)
            ->whereHas('pelayanan_statuses', function ($q) {
                $q->where('status_perawat', 2); // Selesai dengan perawat
            })
            ->whereDoesntHave('pelayanan_statuses', function ($q) {
                $q->where('status_dokter', '>', 0);
            })
            ->orderBy('created_at')
            ->take(5)
            ->get();
    }

    private function ambil_total_antrian_loket($loket_id, $tanggal)
    {
        $loket = Loket::find($loket_id);

        if (! $loket) {
            return 0;
        }

        if ($loket->poli_id) {
            return Pendaftaran::whereDate('tanggal_kujungan', $tanggal)
                ->where('poli_id', $loket->poli_id)
                ->count();
        }

        return Pendaftaran::whereDate('tanggal_kujungan', $tanggal)->count();
    }

    private function ambil_antrian_terakhir_dipanggil($loket_id, $tanggal)
    {
        $loket = Loket::find($loket_id);

        if (! $loket) {
            return null;
        }

        // Ambil antrian yang paling baru dipanggil untuk loket ini
        return Pendaftaran::with('pasien')
            ->whereDate('tanggal_kujungan', $tanggal)
            ->whereHas('status', function ($q) {
                $q->where('status_panggil', '>', 0);
            })
            ->orderBy('updated_at', 'desc')
            ->first();
    }

    private function ambil_antrian_selanjutnya_untuk_dipanggil($loket_id, $tahap, $tanggal)
    {
        $loket = Loket::find($loket_id);

        if (! $loket) {
            return null;
        }

        switch ($tahap) {
            case 'pendaftaran':
                return Pendaftaran::with('pasien')
                    ->whereDate('tanggal_kujungan', $tanggal)
                    ->whereHas('status', function ($q) {
                        $q->where('status_panggil', 0)
                            ->where('status_pendaftaran', 1);
                    })
                    ->orderBy('created_at')
                    ->first();

            case 'perawat':
                return Pendaftaran::with('pasien')
                    ->whereDate('tanggal_kujungan', $tanggal)
                    ->whereHas('status', function ($q) {
                        $q->where('status_panggil', 1);
                    })
                    ->whereDoesntHave('pelayanan_statuses')
                    ->orderBy('created_at')
                    ->first();

            case 'dokter':
                return Pendaftaran::with('pasien')
                    ->whereDate('tanggal_kujungan', $tanggal)
                    ->where('poli_id', $loket->poli_id)
                    ->whereHas('pelayanan_statuses', function ($q) {
                        $q->where('status_perawat', 2);
                    })
                    ->whereDoesntHave('pelayanan_statuses', function ($q) {
                        $q->where('status_dokter', '>', 0);
                    })
                    ->orderBy('created_at')
                    ->first();

            default:
                return null;
        }
    }

    private function perbarui_status_antrian($pendaftaran, $tahap)
    {
        switch ($tahap) {
            case 'pendaftaran':
                // Update status pendaftaran menjadi dipanggil
                $pendaftaran->status()->updateOrCreate(
                    ['register_id' => $pendaftaran->id],
                    [
                        'status_panggil' => 1,
                        // Required fields fallback
                        'nomor_rm' => $pendaftaran->nomor_rm,
                        'pasien_id' => $pendaftaran->pasien_id,
                        'nomor_register' => $pendaftaran->nomor_register,
                        'tanggal_kujungan' => $pendaftaran->tanggal_kujungan,
                        'status_pendaftaran' => 1, // Default active
                    ]
                );
                break;

            case 'perawat':
                // Buat atau update status pelayanan untuk perawat
                Pelayanan_status::updateOrCreate(
                    ['nomor_register' => $pendaftaran->nomor_register],
                    [
                        'pasien_id' => $pendaftaran->pasien_id,
                        'tanggal_kujungan' => $pendaftaran->tanggal_kujungan,
                        'status_perawat' => 1,
                    ]
                );
                break;

            case 'dokter':
                // Update status pelayanan untuk dokter
                Pelayanan_status::updateOrCreate(
                    ['nomor_register' => $pendaftaran->nomor_register],
                    [
                        'pasien_id' => $pendaftaran->pasien_id,
                        'tanggal_kujungan' => $pendaftaran->tanggal_kujungan,
                        'status_dokter' => 1,
                        'waktu_panggil_dokter' => now(),
                    ]
                );
                break;
        }
    }

    private function hitung_menunggu_pendaftaran($tanggal)
    {
        return Pendaftaran::whereDate('tanggal_kujungan', $tanggal)
            ->whereHas('status', function ($q) {
                $q->where('status_panggil', 0)
                    ->where('status_pendaftaran', 1);
            })
            ->count();
    }

    private function hitung_dengan_perawat($tanggal)
    {
        return Pelayanan_status::whereDate('tanggal_kujungan', $tanggal)
            ->where('status_perawat', 1)
            ->count();
    }

    private function hitung_dengan_dokter($tanggal)
    {
        return Pelayanan_status::whereDate('tanggal_kujungan', $tanggal)
            ->where('status_dokter', 1)
            ->count();
    }

    private function hitung_selesai($tanggal)
    {
        return Pelayanan_status::whereDate('tanggal_kujungan', $tanggal)
            ->where('status_dokter', 2)
            ->count();
    }

    private function hitung_rata_rata_waktu_tunggu($tanggal)
    {
        // Hitung rata-rata waktu tunggu dari pendaftaran sampai selesai dengan dokter
        $selesai = Pelayanan_status::whereDate('tanggal_kujungan', $tanggal)
            ->where('status_dokter', 2)
            ->whereNotNull('waktu_panggil_dokter')
            ->get();

        if ($selesai->isEmpty()) {
            return 0;
        }

        $total_menit = 0;
        $jumlah = 0;

        foreach ($selesai as $status) {
            $pendaftaran = Pendaftaran::where('nomor_register', $status->nomor_register)->first();
            if ($pendaftaran) {
                $waktu_mulai = Carbon::parse($pendaftaran->created_at);
                $waktu_selesai = Carbon::parse($status->updated_at);
                $total_menit += $waktu_mulai->diffInMinutes($waktu_selesai);
                $jumlah++;
            }
        }

        return $jumlah > 0 ? round($total_menit / $jumlah) : 0;
    }

    /**
     * Handle panggil antrian
     */
    public function panggil_antrian(Request $request)
    {
        $request->validate([
            'loket_id' => 'required|exists:lokets,id',
            'tahap' => 'required|in:pendaftaran,perawat,dokter',
            'antrian_id' => 'required|exists:pendaftarans,id',
        ]);

        try {
            DB::beginTransaction();

            $loket_id = $request->loket_id;
            $tahap = $request->tahap;
            $antrian_id = $request->antrian_id;
            $hari_ini = now()->toDateString();

            // Dapatkan data antrian
            $antrian = Pendaftaran::with('pasien')
                ->where('id', $antrian_id)
                ->first();

            if (! $antrian) {
                return response()->json([
                    'success' => false,
                    'message' => 'Antrian tidak ditemukan',
                ], 404);
            }

            // Update status antrian berdasarkan tahap
            $this->perbarui_status_antrian($antrian, $tahap);

            // Jika ini tahap pendaftaran, update status_panggil di pendaftaran_statuses
            if ($tahap === 'pendaftaran') {
                $antrian->status()->updateOrCreate(
                    ['register_id' => $antrian->id],
                    [
                        'status_panggil' => 1,
                        'nomor_rm' => $antrian->nomor_rm,
                        'pasien_id' => $antrian->pasien_id,
                        'nomor_register' => $antrian->nomor_register,
                        'tanggal_kujungan' => $antrian->tanggal_kujungan,
                        'status_pendaftaran' => 1, // Default active
                    ] // 1 = Dipanggil
                );

                // BUGFIX: Auto-queue to Perawat
                // Karena tidak ada tombol "Selesai Pendaftaran", kita asumsikan saat dipanggil Pendaftaran
                // pasien juga didaftarkan ke antrian Perawat (Status 1).
                Pelayanan_status::updateOrCreate(
                    ['nomor_register' => $antrian->nomor_register],
                    ['status_perawat' => 1]
                );
            }

            // Jika ini tahap perawat atau dokter, update pelayanan_statuses
            if (in_array($tahap, ['perawat', 'dokter'])) {
                $statusField = $tahap === 'perawat' ? 'status_perawat' : 'status_dokter';

                Pelayanan_status::updateOrCreate(
                    ['nomor_register' => $antrian->nomor_register],
                    [
                        'pasien_id' => $antrian->pasien_id,
                        'tanggal_kujungan' => $antrian->tanggal_kujungan,
                        $statusField => 1, // 1 = Sedang dilayani
                        'waktu_panggil_'.$tahap => now(),
                    ]
                );
            }

            // 1. Cari assignment 'Menunggu' (1) untuk pasien ini
            $activeAssignment = \App\Models\Module\Antrian\LoketAssignment::where('nomor_register', $antrian->nomor_register)
                ->where('status', 1)
                ->first();

            if ($activeAssignment) {
                // 2. AUTO-FINISH: Tandai pasien SEBELUMNYA di loket ini sebagai Selesai (3)
                // Ini menjawab request user: "dipaksa rubah aja... yang terbaru menggantikan yang lama"
                \App\Models\Module\Antrian\LoketAssignment::where('monitor_loket_id', $activeAssignment->monitor_loket_id)
                    ->where('status', 2) // Cari yang sedang 'Serving'
                    ->where('id', '!=', $activeAssignment->id) // Jangan update diri sendiri
                    ->update(['status' => 3]);

                // 3. Update status assignment diri sendiri menjadi 'Sedang Dilayani' (2)
                $activeAssignment->update(['status' => 2]);
            } else {
                // Fallback: Jika tidak ditemukan assignment waiting (misal dipanggil manual tanpa antrian monitor),
                // Coba update ANY assignment status 1 (just in case)
                \App\Models\Module\Antrian\LoketAssignment::where('nomor_register', $antrian->nomor_register)
                    ->where('status', 1)
                    ->update(['status' => 2]);
            }

            // SIMPAN ASSIGNMENT LOKET KE CACHE (12 Jam)
            // Ini untuk mencegah semua monitor "sedang melayani" menampilkan pasien yang sama
            $cacheKey = 'loket_serving_'.$antrian->nomor_register;

            \Illuminate\Support\Facades\Cache::put($cacheKey, $loket_id, now()->addHours(12));

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Antrian berhasil dipanggil',
                'data' => [
                    'antrian' => $antrian->antrian,
                    'nama_pasien' => $antrian->pasien->nama,
                    'no_rm' => $antrian->pasien->no_rm,
                    'tahap' => $tahap,
                    'waktu_panggil' => now()->format('H:i:s'),
                ],
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error memanggil antrian: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Gagal memanggil antrian: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Extract YouTube video ID from a URL or return as-is if already an ID.
     * Supports: full URLs, short URLs (youtu.be), embed URLs, and raw IDs.
     */
    private function extractYoutubeId(?string $input): ?string
    {
        if (empty($input)) {
            return null;
        }

        $input = trim($input);

        // If it looks like a plain video ID (11 chars, no slashes/dots)
        if (preg_match('/^[a-zA-Z0-9_-]{11}$/', $input)) {
            return $input;
        }

        // Try to extract from URL patterns
        $patterns = [
            '/(?:youtube\.com\/watch\?v=|youtube\.com\/embed\/|youtu\.be\/|youtube\.com\/v\/)([a-zA-Z0-9_-]{11})/',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $input, $matches)) {
                return $matches[1];
            }
        }

        // Fallback: return as-is (user might have pasted just an ID that's not exactly 11 chars)
        return $input;
    }
}
