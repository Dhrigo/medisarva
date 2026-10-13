<?php

namespace App\Http\Controllers\Module\Pendaftaran;

use App\Enums\JenisPerawatan;
use App\Exceptions\PelanggaranKeselamatanException;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Module\Integrasi\BPJS\Satu_Sehat_Controller;
use App\Models\Module\Master\Data\Medis\Poli;
use App\Models\Module\Master\Data\Umum\Agama;
use App\Models\Module\Master\Data\Umum\Asuransi;
use App\Models\Module\Master\Data\Umum\Bahasa;
use App\Models\Module\Master\Data\Umum\Bangsa;
use App\Models\Module\Master\Data\Umum\Goldar;
use App\Models\Module\Master\Data\Umum\Kelamin;
use App\Models\Module\Master\Data\Umum\Loket;
// Data master untuk form edit pasien
use App\Models\Module\Master\Data\Umum\Pekerjaan;
use App\Models\Module\Master\Data\Umum\Pendidikan;
use App\Models\Module\Master\Data\Umum\Penjamin;
use App\Models\Module\Master\Data\Umum\Pernikahan;
use App\Models\Module\Master\Data\Umum\Suku;
use App\Models\Module\Pasien\Pasien;
use App\Models\Module\Pelayanan\Pelayanan;
use App\Models\Module\Pelayanan\Pelayanan_status;
use App\Models\Module\Pemdaftaran\Pendaftaran;
use App\Models\Module\SDM\Dokter;
use App\Models\Module\SDM\DokterJadwal;
use App\Services\Antrean\PemberiNomorAntrean;
use App\Services\Pendaftaran\FinalisasiKunjungan;
use App\Traits\AtomicLock;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Laravolt\Indonesia\Models\Province;

class Pendaftaran_Controller extends Controller
{
    use AtomicLock;

    public function index()
    {
        // Data master untuk form edit pasien
        $provinsi = Province::select('id', 'name', 'code')->orderBy('name')->get();
        $kelamin = Kelamin::select('id', 'nama')->get();
        $goldar = Goldar::select('id', 'nama', 'rhesus')->get();
        $pernikahan = Pernikahan::select('id', 'nama')->get();
        $agama = Agama::select('id', 'nama')->get();
        $pendidikan = Pendidikan::select('id', 'nama')->get();
        $pekerjaan = Pekerjaan::select('id', 'name')->get();
        $suku = Suku::select('id', 'nama')->get();
        $bangsa = Bangsa::select('id', 'nama')->get();
        $bahasa = Bahasa::select('id', 'nama')->get();
        $asuransi = Asuransi::select('id', 'nama')->get();

        return Inertia::render('module/pendaftaran/index', [
            'provinsi' => $provinsi,
            'kelamin' => $kelamin,
            'goldar' => $goldar,
            'pernikahan' => $pernikahan,
            'agama' => $agama,
            'pendidikan' => $pendidikan,
            'pekerjaan' => $pekerjaan,
            'suku' => $suku,
            'bangsa' => $bangsa,
            'bahasa' => $bahasa,
            'asuransi' => $asuransi,
        ]);
    }

    public function pendaftaran()
    {
        $title = 'Pasien';
        $pasiens = Pasien::all();
        $poli = Poli::all();

        $today = Carbon::today(); // atau now()->startOfDay()

        $pendaftaran = Pendaftaran::with('status', 'poli', 'dokter.nama', 'pasien', 'penjamin')
            ->whereHas('status', function ($query) {
                $query->whereIn('status_pendaftaran', ['1', '2']);
            })
            ->whereDate('tanggal_kujungan', '=', $today)
            ->whereDoesntHave('apotek') // Filter: yang belum ada di tabel apotek
            ->get();

        $pasienallold = Pendaftaran::whereDate('tanggal_kujungan', '=', $today)
            ->whereHas('status', function ($query) {
                $query->where('status_pendaftaran', '!=', 0);
            })
            ->count();
        $pasienallnewnow = Pendaftaran::with('status')
            ->whereHas('status', function ($query) {
                $query->whereIn('status_pendaftaran', ['3']);
            })
            ->count();

        $penjamin = Penjamin::all();

        $rekapPerPoliDokter = Pendaftaran::whereDate('tanggal_kujungan', $today)
            ->whereHas('dokter.jadwal', function ($query) use ($today) {
                $query->whereDate('start', '=', $today);
            })
            ->whereHas('status', function ($query) {
                $query->where('status_pendaftaran', '!=', 0);
            })
            ->select('poli_id', 'dokter_id', DB::raw('count(*) as jumlah'))
            ->groupBy('poli_id', 'dokter_id')
            ->with(['poli', 'dokter'])
            ->get();

        $jumlahDokter = $rekapPerPoliDokter->count(); // Banyaknya dokter unik
        $totalPasien = $rekapPerPoliDokter->sum('jumlah'); // Total pasien dari semua dokter

        $rekapPerDokter = Pendaftaran::with(['dokter.namauser', 'poli', 'status'])
            ->whereDate('tanggal_kujungan', $today) // filter kujungan hari ini
            ->whereHas('dokter.jadwal', function ($query) use ($today) {
                $query->whereDate('start', '=', $today);
            })
            ->whereHas('status', function ($query) {
                $query->whereIn('status_panggil', [0, 1, 2, 3]);
            })

            ->orderBy('created_at', 'desc')
            ->get()
            ->groupBy('dokter_id')
            ->map(function ($group) {
                $jumlahMenunggu = $group->filter(function ($item) {
                    return $item->status && in_array($item->status->status_panggil, [0, 1]) && $item->status->status_pendaftaran == 2;
                })->count();

                $jumlahDilayani = $group->filter(function ($item) {
                    return $item->status && $item->status->status_panggil == 3;
                })->count();

                // Cari nomor antrian untuk status 2 atau 3
                $pasienAktif = $group->filter(function ($item) {
                    return $item->status && in_array($item->status->status_panggil, [2]);
                })->sortBy('antrian')->first();

                $noAntrian = $pasienAktif ? $pasienAktif->antrian : '-';

                $latest = $group->first();

                // Tentukan status_periksa
                $statusPeriksa = '-';
                if ($latest && $latest->status) {
                    if (
                        $group->contains(function ($item) {
                            return $item->status && in_array($item->status->status_panggil, [0, 1]) && $item->status->status_pendaftaran == 2;
                        })
                    ) {
                        $statusPeriksa = 1; // menungu
                    } elseif (
                        $group->contains(function ($item) {
                            return $item->status && $item->status->status_panggil == 2;
                        })
                    ) {
                        $statusPeriksa = 2; // periksa
                    } else {
                        $statusPeriksa = 3; // kosong
                    }
                }

                return (object) [
                    'dokter' => $latest->dokter,
                    'poli' => $latest->poli,
                    'menunggu' => $jumlahMenunggu,
                    'dilayani' => $jumlahDilayani,
                    'no_antrian' => $noAntrian,
                    'status_periksa' => $statusPeriksa,
                ];
            });

        return view('module.pendaftaran.daftar', compact('title', 'rekapPerDokter', 'jumlahDokter', 'totalPasien', 'rekapPerPoliDokter', 'pendaftaran', 'pasiens', 'penjamin', 'poli', 'pasienallnewnow', 'pasienallold'));
    }

    // 🔹 Ambil semua pasien
    public function getPasienList(Request $request)
    {
        // Server-side pagination untuk performa yang lebih baik
        $perPage = $request->input('per_page', 50); // Default 50 records per page
        $search = $request->input('search', '');

        $query = Pasien::select(
            'id',
            'nama',
            'no_rm',
            'nik',
            'no_bpjs',
            'kodeprovide',
            'verifikasi',
            'tanggal_lahir',
            'telepon',
            'alamat',
            'pst_prol',
            'pst_prb',
            'gen_const'
        );

        // Search functionality
        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('no_rm', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%")
                    ->orWhere('no_bpjs', 'like', "%{$search}%");
            });
        }

        // Paginate with optimized ordering
        $pasien = $query->orderBy('nama', 'asc')->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $pasien->items(),
            'pagination' => [
                'current_page' => $pasien->currentPage(),
                'last_page' => $pasien->lastPage(),
                'per_page' => $pasien->perPage(),
                'total' => $pasien->total(),
                'from' => $pasien->firstItem(),
                'to' => $pasien->lastItem(),
            ],
        ]);
    }

    // 🔹 Ambil semua poli yang sudah dikonfigurasi di loket
    public function getPoliList()
    {
        $poli = Poli::with('loket')
            ->whereHas('loket')
            ->get()
            ->map(function ($poli) {
                return [
                    'id' => $poli->id,
                    'nama' => $poli->nama,
                    'kode' => $poli->kode,
                    'kode_loket' => $poli->loket->nama ?? null,
                ];
            });

        return response()->json([
            'success' => true,
            'data' => $poli,
        ]);
    }

    // 🔹 Ambil semua penjamin
    public function getPenjaminList()
    {
        $penjamin = Penjamin::select('id', 'nama')->get();

        return response()->json([
            'success' => true,
            'data' => $penjamin,
        ]);
    }

    public function getDokterByPoli(Request $request)
    {
        $request->validate([
            'poli_id' => 'required|integer',
            'hari' => 'required|string',
            'jam' => 'required',
        ]);

        $dokter = DokterJadwal::with(['dokter.namapoli'])
            ->whereHas('dokter', function ($q) use ($request) {
                $q->where('poli', $request->poli_id); // karena kolom di tabel 'dokters' adalah 'poli'
            })
            ->where('hari', $request->hari)
            ->where('jam_mulai', '<=', $request->jam)
            ->where('jam_selesai', '>=', $request->jam)
            ->where('aktif', 1)
            ->get()
            ->map(function ($jadwal) {
                return [
                    'id' => $jadwal->dokter->id,
                    'nama' => $jadwal->dokter->nama,
                    'poli' => $jadwal->dokter->namapoli->nama ?? null,
                    'hari' => $jadwal->hari,
                    'jam_mulai' => $jadwal->jam_mulai,
                    'jam_selesai' => $jadwal->jam_selesai,
                ];
            });

        return response()->json([
            'success' => true,
            'data' => $dokter,
        ]);
    }

    public function getHariList()
    {
        $hari = DokterJadwal::select('hari')
            ->distinct()
            ->orderBy('hari')
            ->pluck('hari');

        return response()->json([
            'success' => true,
            'data' => $hari,
        ]);
    }

    public function getMasterData()
    {
        try {
            DB::beginTransaction();
            $pasien = Pasien::select('id', 'nama', 'no_rm', 'nik', 'no_bpjs')
                ->orderBy('nama', 'asc')
                ->limit(100) // Batasi untuk performa
                ->get();

            // Hanya ambil poli yang sudah dikonfigurasi di loket menggunakan relasi
            $poli = Poli::with('loket')
                ->whereHas('loket')
                ->get()
                ->map(function ($poli) {
                    return [
                        'id' => $poli->id,
                        'nama' => $poli->nama,
                        'kode' => $poli->kode,
                        'kode_loket' => $poli->loket->nama ?? null,
                    ];
                });

            $penjamin = Penjamin::select('id', 'nama')->orderBy('nama', 'asc')->get();
            $dokter = Dokter::with('namauser:id,name')->get();

            return response()->json([
                'success' => true,
                'pasien' => $pasien,
                'poli' => $poli,
                'penjamin' => $penjamin,
                'dokter' => $dokter,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memuat data master: '.$e->getMessage(),
            ], 500);
        }
    }

    public function searchPasien(Request $request)
    {
        try {
            $search = $request->input('search', '');
            $limit = $request->input('limit', 20);

            $query = Pasien::select('id', 'nama', 'no_rm', 'nik', 'no_bpjs', 'kodeprovide', 'verifikasi', 'tanggal_lahir', 'telepon', 'alamat', 'pst_prol', 'pst_prb', 'gen_const')
                ->orderBy('nama', 'asc');

            if (! empty($search)) {
                $query->where(function ($q) use ($search) {
                    $q->where('nama', 'like', '%'.$search.'%')
                        ->orWhere('no_rm', 'like', '%'.$search.'%')
                        ->orWhere('nik', 'like', '%'.$search.'%')
                        ->orWhere('no_bpjs', 'like', '%'.$search.'%');
                });
            }

            $pasien = $query->limit($limit)->get();

            return response()->json([
                'success' => true,
                'data' => $pasien,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mencari pasien: '.$e->getMessage(),
            ], 500);
        }
    }

    public function getByPoli($id, Request $request)
    {
        $datetime = $request->input('datetime'); // ex: 2025-04-16 00:30:00

        $dokter = Dokter::where('poli', $id)
            ->whereHas('jadwal', function ($query) use ($datetime) {
                $query->where('start', '<=', $datetime)
                    ->where('end', '>=', $datetime);
            })
            ->with('namauser', 'namapoli', 'namastatuspegawai')
            ->get();

        return response()->json($dokter);
    }

    public function pendaftaranbatal(Request $request)
    {
        try {

            $pendaftaran = Pendaftaran::find($request->batalid_delete);

            // Pastikan data ditemukan
            if (! $pendaftaran) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data pasien Tidak ditemukan.',
                ]);
            }

            $datapendaftaran = $pendaftaran;

            // Hapus pendaftaran langsung
            $datapendaftaran?->delete();

            // Hapus data pelayanan_statuses dan pelayanans yang terkait nomor_register ini
            if ($pendaftaran->nomor_register) {
                Pelayanan_status::where('nomor_register', $pendaftaran->nomor_register)->delete();
                Pelayanan::where('nomor_register', $pendaftaran->nomor_register)->delete();
            }

            return response()->json([
                'success' => true,
                'message' => 'Pendaftaran berhasil dibatalkan.',
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'errors' => $e->errors(),
            ], 422);
        }
    }

    public function store(Request $request)
    {
        // Gunakan AtomicLock untuk mencegah race condition double submit
        return $this->runAtomic('pendaftaran-store:'.$request->pasien_id.':'.$request->tanggal, function () use ($request) {
            try {
                $request->validate([
                    'pasien_id' => 'required|integer|exists:pasiens,id',
                    'poli_id' => 'required|integer|exists:polis,id',
                    'dokter_id' => 'required|integer|exists:dokters,id',
                    'penjamin_id' => 'required|integer|exists:penjamins,id',
                    'jenis_kunjungan' => 'nullable|string|in:sakit,sehat',
                    'perawatan' => [
                        'nullable',
                        'string',
                        'in:rawat_jalan,rawat_inap,igd,promotif_preventif,ranap_kebidanan,Rawat Jalan,Promotif Preventif',
                    ],
                    'tanggal' => 'required|date',
                    'jam' => 'required|string',
                    'pasien_info' => 'required|array',
                    'pasien_info.nama' => 'required|string',
                    'pasien_info.no_rm' => 'required|string',
                ]);

                // Normalisasi jenis perawatan: nilai lama (Rawat Jalan) masuk
                // ke enum baru supaya seluruh alur sambungan konsisten.
                $perawatan = JenisPerawatan::dariNilai($request->perawatan)?->value;

                // Ambil data pasien
                $pasien = Pasien::findOrFail($request->pasien_id);
                $poli = Poli::findOrFail($request->poli_id);
                $dokter = Dokter::findOrFail($request->dokter_id);
                $penjamin = Penjamin::findOrFail($request->penjamin_id);

                // Cegah pendaftaran ganda di hari yang sama untuk penjamin BPJS di poli yang sama
                if ($penjamin && str_contains(strtoupper((string) $penjamin->nama), 'BPJS')) {
                    $alreadyRegisteredToday = Pendaftaran::where('pasien_id', $request->pasien_id)
                        ->whereDate('tanggal_kujungan', $request->tanggal)
                        ->where('poli_id', $request->poli_id)
                        ->exists();
                    if ($alreadyRegisteredToday) {
                        return response()->json([
                            'success' => false,
                            'message' => 'Pasien BPJS sudah terdaftar di poli ini pada hari yang sama. Tidak dapat mendaftar lagi.',
                        ], 422);
                    }
                }

                // Generate nomor register: RRR-KK-JJMM-DDMMYY
                $nomorRegister = $this->generateNomorRegister($request->tanggal, $request->jam, $pasien);

                // Generate nomor antrian via satu sumber kebenaran (berkunci
                // GET_LOCK) agar identik dengan jalur MJKN (laporan 13 Okt).
                // Baris pendaftaran dibuat DI DALAM kunci agar nomor tak mendua.
                $pendaftaran = null;
                $antrian = '';
                app(PemberiNomorAntrean::class)->beriNomor(
                    $request->tanggal,
                    $poli->id,
                    $dokter->id,
                    function (string $nomor) use ($request, $pasien, $nomorRegister, $perawatan, &$pendaftaran, &$antrian): void {
                        $antrian = $nomor;

                        $pendaftaran = Pendaftaran::create([
                            'nomor_register' => $nomorRegister,
                            'tanggal_kujungan' => $request->tanggal.' '.$request->jam.':00',
                            'nomor_rm' => $pasien->no_rm,
                            'antrian' => $antrian,
                            'pasien_id' => $request->pasien_id,
                            'poli_id' => $request->poli_id,
                            'dokter_id' => $request->dokter_id,
                            'Penjamin' => $request->penjamin_id,
                            'jenis_kunjungan' => $request->jenis_kunjungan,
                            'perawatan' => $perawatan,
                            'status' => 1, // 1=offline, 2=online, 3=bpjs/mjkn
                        ]);
                    }
                );

                // Simpan status kehadiran di pelayanan_statuses (0: belum hadir, 1: terdaftar, 2: hadir)
                Pelayanan_status::updateOrCreate(
                    ['nomor_register' => $nomorRegister],
                    [
                        'nomor_register' => $nomorRegister,
                        'pasien_id' => $request->pasien_id,
                        'tanggal_kujungan' => $request->tanggal.' '.$request->jam.':00',
                        'status_daftar' => 1,
                    ]
                );

                // Trigger announcement untuk pendaftaran baru
                cache()->put('force_announce_antrian', $antrian, now()->addSeconds(10));
                cache()->put('monitor_last_update', microtime(true), now()->addSeconds(1));

                // ---- START SATU SEHAT ENCOUNTER SYNC ----
                try {
                    // Cek kelengkapan data IHS (Pasien & Dokter)
                    if (! empty($pasien->kode_ihs) && ! empty($dokter->kode_satu)) {
                        $satuSehat = new Satu_Sehat_Controller;
                        $token = $satuSehat->get_token();

                        // Pastikan token valid dan memiliki organization ID
                        if (! empty($token['access_token']) && ! empty($token['organization'])) {
                            $startTimeStr = Carbon::parse($request->tanggal.' '.$request->jam.':00')->format('Y-m-d\TH:i:sP');

                            $encounterData = [
                                'patient_id' => $pasien->kode_ihs,
                                'patient_name' => $pasien->nama,
                                'practitioner_id' => $dokter->kode_satu,
                                'practitioner_name' => $dokter->nama,
                                'location_id' => '4ccce645-1539-49bd-b541-f252368d91cd', // Fallback ke Org ID sementara
                                'location_display' => 'Ruang 1A, Poliklinik Bedah Rawat Jalan Terpadu, Lantai 2, Gedung G', // Default display
                                'start_time' => $startTimeStr,
                            ];

                            // Fire & Forget (Log only)
                            $responseEncounter = $satuSehat->post_encounter_data($encounterData);
                            $resContent = $responseEncounter->getContent();
                            $resJson = json_decode($resContent, true);

                            if (($resJson['status'] ?? '') !== 'success') {
                                Log::warning('Satu Sehat Encounter Sync Failed: '.($resJson['message'] ?? 'Unknown error'));
                            } else {
                                Log::info('Satu Sehat Encounter Synced: '.($resJson['data']['id'] ?? 'Success'));
                            }
                        }
                    } else {
                        Log::info('Skipping Satu Sehat Sync: Missing IHS ID for Patient or Doctor.');
                    }
                } catch (\Exception $e) {
                    Log::error('Error processing Satu Sehat Encounter: '.$e->getMessage());
                }
                // ---- END SATU SEHAT ENCOUNTER SYNC ----

                return response()->json([
                    'success' => true,
                    'message' => 'Pendaftaran berhasil disimpan',
                    'data' => [
                        'nomor_register' => $nomorRegister,
                        'antrian' => $antrian,
                        // Halaman tujuan tergantung jenis perawatan: rawat
                        // inap → tempat tidur; IGD → triase; dsb. (enum).
                        'tujuan' => JenisPerawatan::dariNilai($perawatan)
                            ?->tujuanSetelahDaftar() ?? '/pendaftaran',
                    ],
                ]);
            } catch (ValidationException $e) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validasi gagal',
                    'errors' => $e->errors(),
                ], 422);
            } catch (\Exception $e) {
                Log::error('Error storing pendaftaran: '.$e->getMessage());

                return response()->json([
                    'success' => false,
                    'message' => 'Terjadi kesalahan saat menyimpan pendaftaran: '.$e->getMessage(),
                ], 500);
            }
        });
    }

    private function generateNomorRegister($tanggal, $jam, $pasien)
    {
        $tanggalObj = Carbon::parse($tanggal);
        $tanggalStr = $tanggalObj->format('dmY');

        // Jam hadir HH (2 digit)
        $jamDigits = preg_replace('/[^0-9]/', '', (string) $jam);
        $jamhadir = str_pad(substr($jamDigits, 0, 2), 2, '0', STR_PAD_LEFT);

        // Kode kelamin: 01 laki, 02 perempuan (fallback 00 jika tidak diketahui)
        $kodeKelamin = '00';
        $seks = (string) ($pasien->seks ?? '');
        if ($seks === '1' || $seks === 'L' || strtolower($seks) === 'laki-laki') {
            $kodeKelamin = '01';
        } elseif ($seks === '2' || $seks === 'P' || strtolower($seks) === 'perempuan') {
            $kodeKelamin = '02';
        }

        return DB::transaction(function () use ($tanggalObj, $tanggalStr, $jamhadir, $kodeKelamin) {
            $maxAttempts = 100; // Tingkatkan maksimum percobaan
            $attempt = 0;

            do {
                // Generate sequential number berdasarkan jumlah pendaftaran per JAM hari ini
                // Hitung pendaftaran dengan jam yang sama pada hari yang sama
                $countThisHour = Pendaftaran::whereDate('tanggal_kujungan', $tanggalObj->toDateString())
                    ->where('nomor_register', 'like', '%-'.$kodeKelamin.'-'.$jamhadir.'%')
                    ->lockForUpdate()
                    ->count();

                // Kombinasi counter + attempt untuk memastikan unique
                $sequenceNumber = str_pad((string) ($countThisHour + 1 + $attempt), 3, '0', STR_PAD_LEFT);

                // Format: RRR-KK-JJMM-DDMMYY
                $nomorRegister = $sequenceNumber.'-'.$kodeKelamin.'-'.$jamhadir.substr($tanggalStr, 4, 2).'-'.$tanggalStr;

                // Cek apakah nomor sudah digunakan
                $exists = Pendaftaran::where('nomor_register', $nomorRegister)
                    ->lockForUpdate()
                    ->exists();

                if (! $exists) {
                    return $nomorRegister;
                }

                $attempt++;
            } while ($attempt < $maxAttempts);

            // Fallback: gunakan microtime untuk memastikan 100% unique
            $uniqueId = str_pad((string) ((int) (microtime(true) * 1000) % 1000), 3, '0', STR_PAD_LEFT);

            return $uniqueId.'-'.$kodeKelamin.'-'.$jamhadir.substr($tanggalStr, 4, 2).'-'.$tanggalStr;
        }, 5); // Tingkatkan retry attempts untuk transaction
    }

    private function generateAntrian($tanggal, $poliId, $dokterId)
    {
        // Ambil data loket berdasarkan poli_id
        $antrian = Loket::where('poli_id', $poliId)->first();
        if (! $antrian) {
            // Fallback jika tidak ada loket, gunakan format sederhana
            $today = Carbon::parse($tanggal);
            $last = Pendaftaran::where('poli_id', $poliId)
                ->where('dokter_id', $dokterId)
                ->whereDate('tanggal_kujungan', $today)
                ->orderBy('antrian', 'desc')
                ->first();
            $nextNumber = $last ? ((int) $last->antrian) + 1 : 1;

            return (string) $nextNumber;
        }

        $today = Carbon::parse($tanggal);
        $prefix = $antrian->nama;

        // Hitung jumlah pendaftaran dengan prefix yang EXACT pada hari yang sama
        // Menggunakan REGEXP untuk memastikan format exact: PREFIX-ANGKA
        // Pattern: ^PREFIX-[0-9]+$ (contoh: ^A-[0-9]+$ akan match A-1, A-2, tapi tidak AB-1)
        $count = Pendaftaran::where('antrian', 'REGEXP', '^'.$prefix.'-[0-9]+$')
            ->whereDate('tanggal_kujungan', $today)
            ->count();

        // Nomor antrian berikutnya adalah count + 1
        $nextNumber = $count + 1;
        $antrianBaru = $prefix.'-'.$nextNumber;

        return $antrianBaru;
    }

    public function getData(Request $request)
    {
        try {
            // Ambil parameter tanggal dari query string, default hari ini
            $tanggal = $request->query('tanggal');
            $filterDate = $tanggal ? Carbon::parse($tanggal) : Carbon::today();

            // Ambil data pendaftaran berdasarkan tanggal filter
            $pendaftaran = Pendaftaran::with(['poli', 'dokter', 'pasien', 'penjamin'])
                ->whereDate('tanggal_kujungan', '=', $filterDate)
                ->orderBy('created_at', 'desc')
                ->get();

            // Ambil status dari pelayanan_statuses dan map by nomor_register
            $registers = $pendaftaran->pluck('nomor_register')->filter()->values();
            $statusMap = Pelayanan_status::whereIn('nomor_register', $registers)
                ->get()->keyBy('nomor_register');

            // Keluarkan data yang sudah dibatalkan (status_daftar = 0)
            $pendaftaran = $pendaftaran->filter(function ($p) use ($statusMap) {
                $ps = $statusMap->get($p->nomor_register);
                $statusDaftar = (int) ((optional($ps)->status_daftar) ?? 1);

                return in_array($statusDaftar, [1, 2, 3], true);
            })->values();

            // Bentuk array dengan field 'status' kompatibel untuk frontend (bukan relation Eloquent)
            $pendaftaran = $pendaftaran->map(function ($p) use ($statusMap) {
                $ps = $statusMap->get($p->nomor_register);
                // Pastikan default 1 diterapkan sebelum casting agar tidak menjadi 0 saat null
                $statusDaftar = (int) ((optional($ps)->status_daftar) ?? 1); // 1: terdaftar, 2: hadir
                $statusPerawat = (int) optional($ps)->status_perawat ?? 0; // 0/1/2 stage perawat
                $statusDokter = (int) optional($ps)->status_dokter ?? 0; // 0/1/2 stage dokter
                $statusBidan = (int) optional($ps)->status_bidan ?? null; // 0 menunggu, 1 dilayani, 2/3/4 selesai tahap
                $poliKode = strtoupper((string) optional($p->poli)->kode);

                // Mapping ke field lama:
                // - status_pendaftaran: gunakan status_daftar (1/2)
                // - status_panggil: 0=menunggu, 1=menunggu, 2=periksa, 3=selesai
                $statusPanggil = 0;
                // Gunakan status perawat untuk status_panggil (logic standar untuk semua poli termasuk KIA)
                if ($statusPerawat === 0) {
                    $statusPanggil = 0;
                } elseif ($statusPerawat === 1) {
                    $statusPanggil = 2;
                } elseif ($statusPerawat >= 2) {
                    $statusPanggil = 3;
                }

                $asArray = $p->toArray();
                $asArray['status'] = [
                    'id' => $p->id,
                    'status_pendaftaran' => $statusDaftar,
                    'status_panggil' => $statusPanggil,
                    // 1=Offline, 2=Online, 3=BPJS/MJKN — baca dari kolom pendaftarans.status
                    'Status_aplikasi' => (int) ($p->status ?? 1),
                    'status_bidan' => $statusBidan,
                    'status_perawat' => $statusPerawat,
                    'status_dokter' => $statusDokter, // Add status_dokter field
                    // Tambahkan status perawat untuk status_pendaftaran 1 dan 3
                    'sudah_periksa_perawat' => in_array($statusDaftar, [1, 3], true),
                ];

                return $asArray;
            });

            // Custom sorting: Menunggu -> Hadir -> Sudah Diperiksa Perawat
            $pendaftaran = $pendaftaran->sort(function ($a, $b) {
                $statusA = $a['status'] ?? null;
                $statusB = $b['status'] ?? null;

                // Fungsi untuk menentukan prioritas status
                $getPriority = function ($status) {
                    if (! $status) {
                        return 999;
                    }

                    $statusPendaftaran = (int) ($status['status_pendaftaran'] ?? 1);
                    $statusPanggil = (int) ($status['status_panggil'] ?? 0);

                    // Priority 1: Menunggu (status_pendaftaran = 1 atau status_panggil = 0,1)
                    if ($statusPendaftaran === 1 || in_array($statusPanggil, [0, 1])) {
                        return 1;
                    }

                    // Priority 2: Hadir (status_pendaftaran = 2 dan belum diperiksa perawat)
                    if ($statusPendaftaran === 2 && $statusPanggil !== 3) {
                        return 2;
                    }

                    // Priority 3: Sudah Diperiksa Perawat (status_panggil = 3 atau selesai)
                    return 3;
                };

                $priorityA = $getPriority($statusA);
                $priorityB = $getPriority($statusB);

                // Jika prioritas berbeda, urutkan berdasarkan prioritas
                if ($priorityA !== $priorityB) {
                    return $priorityA - $priorityB;
                }

                // Jika prioritas sama, urutkan berdasarkan antrian dinamis (A-1, B-1, A-2, C-1, etc.)
                $antrianA = $a['antrian'] ?? '';
                $antrianB = $b['antrian'] ?? '';

                // Parse prefix dan nomor dari antrian (misal: A-1 -> prefix: A, nomor: 1)
                preg_match('/^([A-Z]+)-?(\d+)$/', $antrianA, $matchesA);
                preg_match('/^([A-Z]+)-?(\d+)$/', $antrianB, $matchesB);

                $prefixA = $matchesA[1] ?? '';
                $nomorA = (int) ($matchesA[2] ?? 0);
                $prefixB = $matchesB[1] ?? '';
                $nomorB = (int) ($matchesB[2] ?? 0);

                // Buat urutan alternating: A-1, B-1, C-1, A-2, B-2, C-2, dst
                // Formula: (nomor - 1) * jumlah_prefix + urutan_prefix
                $getAlternatingOrder = function ($prefix, $nomor) {
                    // Konversi prefix ke angka (A=0, B=1, C=2, dst)
                    $prefixOrder = ord($prefix) - ord('A');

                    // Asumsi maksimal 26 prefix (A-Z), bisa disesuaikan
                    return ($nomor - 1) * 26 + $prefixOrder;
                };

                $orderA = $getAlternatingOrder($prefixA, $nomorA);
                $orderB = $getAlternatingOrder($prefixB, $nomorB);

                return $orderA - $orderB;
            })->values();

            // Rekap dokter (kompatibel dengan item array hasil map di atas)
            $rekapDokter = $pendaftaran
                ->groupBy('dokter_id')
                ->map(function ($group) use ($statusMap) {
                    // Pendaftaran: status_daftar = 3
                    $jumlahPendaftaran = $group->filter(function ($item) use ($statusMap) {
                        $nr = $item['nomor_register'] ?? null;
                        $ps = $nr ? optional($statusMap->get($nr)) : null;
                        $statusDaftar = (int) optional($ps)->status_daftar ?? 1;

                        return $statusDaftar === 1;
                    })->count();

                    // Menunggu Dokter: status_daftar 2-3, status_perawat 0-2, dan status_dokter = 0 (atau status_bidan = 0)
                    $jumlahMenungguPerawat = $group->filter(function ($item) use ($statusMap) {
                        $nr = $item['nomor_register'] ?? null;
                        $ps = $nr ? optional($statusMap->get($nr)) : null;
                        $poliKode = strtoupper((string) optional($item['poli'])['kode'] ?? '');
                        $statusDaftar = (int) optional($ps)->status_daftar ?? 1;
                        $statusPerawat = (int) optional($ps)->status_perawat ?? 0;

                        // status_daftar harus 2 atau 3
                        if ($statusDaftar < 2 || $statusDaftar > 3) {
                            return false;
                        }

                        // status_perawat harus 0, 1, atau 2
                        if ($statusPerawat < 0 || $statusPerawat > 2) {
                            return false;
                        }

                        if ($poliKode === 'K') {
                            $status = $item['status'] ?? null;
                            $sb = (int) ($status['status_bidan'] ?? -1);

                            return $sb === 0; // menunggu bidan
                        } else {
                            $sd = (int) optional($ps)->status_dokter ?? 0;

                            return $sd === 0; // menunggu dokter
                        }
                    })->count();

                    // Sedang Diperiksa: status_dokter atau status_bidan 1-2
                    $jumlahSedangDiperiksa = $group->filter(function ($item) use ($statusMap) {
                        $nr = $item['nomor_register'] ?? null;
                        $ps = $nr ? optional($statusMap->get($nr)) : null;
                        $poliKode = strtoupper((string) optional($item['poli'])['kode'] ?? '');

                        if ($poliKode === 'K') {
                            $status = $item['status'] ?? null;
                            $sb = (int) ($status['status_bidan'] ?? -1);

                            return $sb >= 1 && $sb <= 2; // sedang diperiksa bidan (1-2)
                        } else {
                            $sd = (int) optional($ps)->status_dokter ?? 0;

                            return $sd >= 1 && $sd <= 2; // sedang diperiksa dokter (1-2)
                        }
                    })->count();

                    // Total Dilayani: status_dokter atau status_bidan 3-4
                    $jumlahDilayani = $group->filter(function ($item) use ($statusMap) {
                        $nr = $item['nomor_register'] ?? null;
                        $ps = $nr ? optional($statusMap->get($nr)) : null;
                        $poliKode = strtoupper((string) optional($item['poli'])['kode'] ?? '');

                        if ($poliKode === 'K') {
                            $status = $item['status'] ?? null;
                            $sb = (int) ($status['status_bidan'] ?? -1);

                            return $sb >= 3 && $sb <= 4; // selesai dilayani bidan (3-4)
                        } else {
                            $sd = (int) optional($ps)->status_dokter ?? 0;

                            return $sd >= 3 && $sd <= 4; // selesai dilayani dokter (3-4)
                        }
                    })->count();

                    // No Antrian: pasien yang sedang di dalam ruang dokter (status_dokter 1-2)
                    $pasienSedangDiperiksa = $group->filter(function ($item) use ($statusMap) {
                        $nr = $item['nomor_register'] ?? null;
                        $ps = $nr ? optional($statusMap->get($nr)) : null;
                        $poliKode = strtoupper((string) optional($item['poli'])['kode'] ?? '');

                        if ($poliKode === 'K') {
                            $status = $item['status'] ?? null;
                            $sb = (int) ($status['status_bidan'] ?? -1);

                            return $sb >= 1 && $sb <= 2; // sedang di ruang bidan (1-2)
                        } else {
                            $sd = (int) optional($ps)->status_dokter ?? 0;

                            return $sd >= 1 && $sd <= 2; // sedang di ruang dokter (1-2)
                        }
                    })->sortBy('antrian');

                    // Tentukan nomor antrian yang ditampilkan
                    // Hanya tampilkan jika ada pasien yang sedang diperiksa (status_dokter/bidan 1-2)
                    $noAntrian = '-';
                    if ($pasienSedangDiperiksa->isNotEmpty()) {
                        // Tampilkan antrian pasien yang sedang diperiksa
                        $noAntrian = $pasienSedangDiperiksa->first()['antrian'] ?? '-';
                    }
                    // Jika tidak ada yang sedang diperiksa, tetap tampilkan "-"
                    $latest = $group->first();

                    // Tentukan Status Dokter berdasarkan kondisi pasien
                    $statusPeriksa = 'kosong';

                    // Cek apakah ada pasien yang sedang diperiksa (status_dokter/bidan 1-2)
                    $hasSedangDiperiksa = $group->contains(function ($item) use ($statusMap) {
                        $nr = $item['nomor_register'] ?? null;
                        $ps = $nr ? optional($statusMap->get($nr)) : null;
                        $poliKode = strtoupper((string) optional($item['poli'])['kode'] ?? '');

                        if ($poliKode === 'K') {
                            $status = $item['status'] ?? null;
                            $sb = (int) ($status['status_bidan'] ?? -1);

                            return $sb >= 1 && $sb <= 2; // sedang diperiksa bidan (1-2)
                        } else {
                            $sd = (int) optional($ps)->status_dokter ?? 0;

                            return $sd >= 1 && $sd <= 2; // sedang diperiksa dokter (1-2)
                        }
                    });

                    // Cek apakah ada pasien yang menunggu dokter
                    $hasMenungguDokter = $group->contains(function ($item) use ($statusMap) {
                        $nr = $item['nomor_register'] ?? null;
                        $ps = $nr ? optional($statusMap->get($nr)) : null;
                        $poliKode = strtoupper((string) optional($item['poli'])['kode'] ?? '');
                        $statusDaftar = (int) optional($ps)->status_daftar ?? 1;
                        $statusPerawat = (int) optional($ps)->status_perawat ?? 0;

                        // status_daftar 2-3, status_perawat 0-2
                        if ($statusDaftar < 2 || $statusDaftar > 3) {
                            return false;
                        }
                        if ($statusPerawat < 0 || $statusPerawat > 2) {
                            return false;
                        }

                        if ($poliKode === 'K') {
                            $status = $item['status'] ?? null;
                            $sb = (int) ($status['status_bidan'] ?? -1);

                            return $sb === 0; // menunggu bidan
                        } else {
                            $sd = (int) optional($ps)->status_dokter ?? 0;

                            return $sd === 0; // menunggu dokter
                        }
                    });

                    // Tentukan status berdasarkan prioritas
                    if ($hasSedangDiperiksa) {
                        $statusPeriksa = 'sedang memeriksa'; // ada pasien di ruang dokter
                    } elseif ($hasMenungguDokter) {
                        $statusPeriksa = 'menunggu'; // ada pasien menunggu dokter
                    } elseif ($jumlahPendaftaran > 0) {
                        $statusPeriksa = 'menunggu'; // ada pasien baru daftar
                    } else {
                        $statusPeriksa = 'kosong'; // tidak ada pasien
                    }

                    return (object) [
                        'dokter' => $latest['dokter'] ?? null,
                        'poli' => $latest['poli'] ?? null,
                        'pendaftaran' => $jumlahPendaftaran,
                        'menunggu_perawat' => $jumlahMenungguPerawat,
                        'sedang_diperiksa' => $jumlahSedangDiperiksa,
                        'dilayani' => $jumlahDilayani,
                        'no_antrian' => $noAntrian,
                        'status_periksa' => $statusPeriksa,
                    ];
                });

            // Statistics
            $totalTerdaftar = $pendaftaran->count();

            $jumlahDokter = $rekapDokter->count();
            // Total Pasien = pasien yang status pendaftaran = 2 dan 3
            $totalPasien = $pendaftaran->filter(function ($item) {
                $status = $item['status'] ?? null;
                $statusPendaftaran = (int) ($status['status_pendaftaran'] ?? 0);

                return in_array($statusPendaftaran, [2, 3], true);
            })->count();
            $pasienSelesai = $rekapDokter->sum('dilayani');

            return response()->json([
                'success' => true,
                'data' => [
                    'pendaftaran' => $pendaftaran,
                    'rekap_dokter' => $rekapDokter->values(),
                    'statistics' => [
                        'total_terdaftar' => $totalTerdaftar,
                        'jumlah_dokter' => $jumlahDokter,
                        'total_pasien' => $totalPasien,
                        'pasien_selesai' => $pasienSelesai,
                    ],
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Error getting pendaftaran data: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Gagal memuat data pendaftaran: '.$e->getMessage(),
            ], 500);
        }
    }

    public function updateDokter(Request $request)
    {
        try {
            $request->validate([
                'rubahdokter_id' => 'required|integer|exists:pendaftarans,id',
                'dokter_id_update' => 'required|integer|exists:dokters,id',
            ]);

            $pendaftaran = Pendaftaran::findOrFail($request->rubahdokter_id);
            $dokterBaru = Dokter::findOrFail($request->dokter_id_update);

            // Update dokter di pendaftaran
            $pendaftaran->update([
                'dokter_id' => $request->dokter_id_update,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Dokter berhasil diupdate',
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            Log::error('Error updating dokter: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengupdate dokter: '.$e->getMessage(),
            ], 500);
        }
    }

    public function pendaftaranhadir(Request $request)
    {
        try {
            $pendaftaran = Pendaftaran::find($request->hadirid_delete);

            // Pastikan data ditemukan
            if (! $pendaftaran) {
                return response()->json([
                    'success' => false,
                    'message' => 'Pendaftaran tidak ditemukan.',
                ], 404);
            }

            $datapendaftaran = $pendaftaran;

            if (! $datapendaftaran) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data pendaftaran tidak ditemukan.',
                ], 404);
            }

            // Buat atau update data pelayanan
            Pelayanan::updateOrCreate(
                ['nomor_register' => $datapendaftaran->nomor_register],
                [
                    'nomor_rm' => $datapendaftaran->nomor_rm,
                    'pasien_id' => $datapendaftaran->pasien_id,
                    'tanggal_kujungan' => $datapendaftaran->tanggal_kujungan,
                    'poli_id' => $datapendaftaran->poli_id,
                    'dokter_id' => $datapendaftaran->dokter_id,
                ]
            );

            // Deteksi poli KIA (kode 'K') untuk alur langsung ke Bidan
            $poli = Poli::where('id', $datapendaftaran->poli_id)->first();

            // Update status daftar di pelayanan_statuses: 2 (hadir)
            // Jika KIA: set juga status_bidan=0 (menunggu bidan)
            $statusFields = [
                'pasien_id' => $datapendaftaran->pasien_id,
                'tanggal_kujungan' => $datapendaftaran->tanggal_kujungan,
                'status_daftar' => 2,
            ];

            Pelayanan_status::updateOrCreate(
                ['nomor_register' => $datapendaftaran->nomor_register],
                $statusFields
            );

            return response()->json([
                'success' => true,
                'message' => 'Status kehadiran berhasil diupdate.',
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Tampilkan seluruh temuan gerbang keselamatan tanpa mengubah apa pun.
     *
     * Dipakai layar konfirmasi agar petugas melihat aturan mana yang dilanggar
     * sebelum memutuskan finalisasi.
     */
    public function periksaFinalisasi(Request $request, Pendaftaran $pendaftaran)
    {
        $hasil = app(FinalisasiKunjungan::class)->periksa($pendaftaran);

        return response()->json([
            'success' => true,
            'memblokir' => $hasil->adaYangMemblokir(),
            'temuan' => array_map(fn ($temuan) => $temuan->keArray(), $hasil->temuan),
        ]);
    }

    /**
     * Finalkan kunjungan.
     *
     * Meniru SIMGOS yang menolak finalisasi dengan ApiProblem(405) saat enam
     * validasi obat dilanggar. Berbeda dari SIMGOS, melewati aturan di sini
     * wajib tercatat beserta petugas dan alasannya.
     */
    public function finalkan(Request $request, Pendaftaran $pendaftaran)
    {
        if (! $request->user()->can('pelayanan.kunjungan_final')) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak berwenang memfinalkan kunjungan.',
            ], 403);
        }

        $data = $request->validate([
            'temuan_bypass' => ['nullable', 'array'],
            'temuan_bypass.*' => ['integer', 'min:0'],
            'alasan_bypass' => [
                Rule::requiredIf(fn (): bool => $request->filled('temuan_bypass')),
                'nullable', 'string', 'min:10', 'max:1000',
            ],
        ]);

        try {
            $hasil = app(FinalisasiKunjungan::class)->finalkan(
                $pendaftaran,
                $request->user()->id,
                $data['temuan_bypass'] ?? [],
                $data['alasan_bypass'] ?? null,
            );
        } catch (PelanggaranKeselamatanException $exception) {
            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
            ], 405);
        }

        return response()->json([
            'success' => true,
            'message' => 'Kunjungan difinalkan.',
            'stok_dikurangi' => count($hasil['stok']),
        ]);
    }

    /**
     * Batalkan finalisasi.
     *
     * Stok yang dipotong saat finalisasi dikembalikan, karena kunjungan tidak
     * lagi dianggap selesai.
     */
    public function batalFinalkan(Request $request, Pendaftaran $pendaftaran)
    {
        if (! $request->user()->can('pelayanan.kunjungan_batal_final')) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak berwenang membatalkan finalisasi kunjungan.',
            ], 403);
        }

        $data = $request->validate([
            'alasan' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        try {
            $hasil = app(FinalisasiKunjungan::class)->batalFinalkan(
                $pendaftaran,
                $request->user()->id,
                $data['alasan'],
            );
        } catch (PelanggaranKeselamatanException $exception) {
            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
            ], 405);
        }

        return response()->json([
            'success' => true,
            'message' => 'Finalisasi kunjungan dibatalkan.',
            'stok_dikembalikan' => count($hasil['stok']),
        ]);
    }
}
