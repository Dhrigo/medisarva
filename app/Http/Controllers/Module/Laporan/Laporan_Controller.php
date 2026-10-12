<?php

namespace App\Http\Controllers\Module\Laporan;

use App\Exports\ApotekExport;
use App\Exports\GenericArrayExport;
use App\Exports\KasirExport;
use App\Exports\Pelayanan\AntrianExport;
use App\Exports\Pelayanan\DokterExport;
use App\Exports\Pelayanan\PendaftaranExport;
use App\Exports\Pelayanan\PerawatExport;
use App\Exports\Pelayanan\TopIcd10Export;
use App\Exports\StokPenyesuaianExport;
use App\Http\Controllers\Controller;
use App\Models\Module\Apotek\Apotek;
use App\Models\Module\Gudang\PengeluaranBarang;
use App\Models\Module\Gudang\Stok_Penyesuaian;
use App\Models\Module\Kasir\Kasir;
use App\Models\Module\Kasir\Kasir_Detail;
use App\Models\Module\Master\Data\Medis\Poli;
use App\Models\Module\Pelayanan\Pelayanan_Soap_Dokter_Icd;
use App\Models\Module\Pembelian\Pembelian;
use App\Models\Module\Pemdaftaran\Antrian_Pasien;
use App\Models\Module\Pemdaftaran\Pendaftaran;
use App\Models\Module\SDM\Dokter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;

class Laporan_Controller extends Controller
{
    /**
     * Helper function to convert gender code to text
     * 1 = Laki-laki, 2 = Perempuan, L = Laki-laki, P = Perempuan
     */
    private function formatGender($seks)
    {
        if ($seks == '1' || strtoupper($seks) == 'L') {
            return 'Laki-laki';
        } elseif ($seks == '2' || strtoupper($seks) == 'P') {
            return 'Perempuan';
        }

        return $seks ?? '-';
    }

    /**
     * Helper function to format alergi value
     * 00 = Tidak ada
     */
    private function formatAlergi($value)
    {
        if ($value === '00' || $value === 0 || $value === '0') {
            return 'Tidak ada';
        }

        return $value ?? '';
    }

    private function htmlToPlain($html)
    {
        if ($html === null) {
            return '';
        }
        $s = (string) $html;
        $s = preg_replace('/<\s*br\s*\/?\s*>/i', "\n", $s);
        $s = preg_replace('/<\s*\/\s*p\s*>/i', "\n", $s);
        $s = strip_tags($s);
        $s = html_entity_decode($s, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $s = preg_replace('/\h+/', ' ', $s);
        $s = preg_replace('/\v{3,}/', "\n\n", $s);

        return trim($s);
    }

    public function pendataan_antrian(Request $request)
    {
        $title = 'Data Antrian';
        $load = $request->get('load', 0); // 0 = tidak load data, 1 = load data

        if (! $load) {
            return Inertia::render('module/laporan/antrian/index', [
                'title' => $title,
                'antrianData' => [
                    'data' => [],
                    'current_page' => 1,
                    'last_page' => 1,
                    'per_page' => 50,
                    'total' => 0,
                ],
                'filters' => [
                    'tanggal_awal' => '',
                    'tanggal_akhir' => '',
                    'search' => '',
                    'per_page' => 50,
                ],
            ]);
        }

        // Ambil filter dari request
        $search = $request->get('search', '');
        $perPage = $request->get('per_page', 50);
        $tanggalAwal = $request->get('tanggal_awal', '');
        $tanggalAkhir = $request->get('tanggal_akhir', '');

        $query = Antrian_Pasien::with('pasien');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('nomor_antrian', 'like', "%{$search}%")
                    ->orWhereHas('pasien', function ($pq) use ($search) {
                        $pq->where('no_rm', 'like', "%{$search}%")
                            ->orWhere('nama', 'like', "%{$search}%")
                            ->orWhere('nik', 'like', "%{$search}%");
                    });
            });
        }

        if ($tanggalAwal) {
            $query->whereDate('created_at', '>=', $tanggalAwal);
        }
        if ($tanggalAkhir) {
            $query->whereDate('created_at', '<=', $tanggalAkhir);
        }

        $query->orderBy('created_at', 'desc');

        $data = $query->paginate($perPage);

        return Inertia::render('module/laporan/antrian/index', [
            'title' => $title,
            'antrianData' => $data,
            'filters' => [
                'tanggal_awal' => $tanggalAwal,
                'tanggal_akhir' => $tanggalAkhir,
                'search' => $search,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function export_antrian(Request $request)
    {
        $tanggalAwal = $request->input('tanggal_awal', '');
        $tanggalAkhir = $request->input('tanggal_akhir', '');
        $search = $request->input('search', '');

        $query = Antrian_Pasien::with('pasien');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('prefix', 'like', "%{$search}%")
                    ->orWhere('nomor', 'like', "%{$search}%")
                    ->orWhereHas('pasien', function ($pq) use ($search) {
                        $pq->where('no_rm', 'like', "%{$search}%")
                            ->orWhere('nama', 'like', "%{$search}%")
                            ->orWhere('nik', 'like', "%{$search}%");
                    });
            });
        }

        if ($tanggalAwal) {
            $query->whereDate('tanggal', '>=', $tanggalAwal);
        }
        if ($tanggalAkhir) {
            $query->whereDate('tanggal', '<=', $tanggalAkhir);
        }

        $query->orderBy('tanggal', 'asc')
            ->orderBy('nomor', 'asc');

        $data = $query->get();

        $headers = ['No', 'No RM', 'NIK', 'Nama Pasien', 'Jenis Kelamin', 'Nomor Antrian', 'Tanggal'];

        $rows = $data->map(function ($item, $index) {
            $pasien = $item->pasien;

            // Map jenis kelamin: 1 = Laki-laki, 2 = Perempuan
            $jenisKelamin = '-';
            if ($pasien && $pasien->seks) {
                $seks = strtolower(trim($pasien->seks));
                if ($seks === '1' || $seks === 'l' || $seks === 'laki-laki' || $seks === 'laki laki') {
                    $jenisKelamin = 'Laki-laki';
                } elseif ($seks === '2' || $seks === 'p' || $seks === 'perempuan') {
                    $jenisKelamin = 'Perempuan';
                } else {
                    $jenisKelamin = $pasien->seks;
                }
            }

            return [
                $index + 1,
                $pasien->no_rm ?? '-',
                $pasien->nik ?? '-',
                $pasien->nama ?? '-',
                $jenisKelamin,
                $item->prefix.$item->nomor,
                $item->tanggal ? date('d/m/Y', strtotime($item->tanggal)) : '-',
            ];
        })->toArray();

        $filename = 'laporan_antrian_'.($tanggalAwal ?: now()->format('Y-m-d')).'_'.($tanggalAkhir ?: now()->format('Y-m-d')).'.xlsx';

        return Excel::download(new AntrianExport($headers, $rows, $tanggalAwal, $tanggalAkhir), $filename);
    }

    public function pendataan_pendaftaran(Request $request)
    {
        $title = 'Data Pendaftaran';
        $load = $request->get('load', 0);

        if (! $load) {
            $poliList = DB::table('polis')->select('id', 'nama')->orderBy('nama')->get();
            $dokterList = DB::table('dokters')
                ->join('users', 'dokters.users', '=', 'users.id')
                ->select('dokters.id', 'users.name as nama')
                ->orderBy('users.name')
                ->get();

            return Inertia::render('module/laporan/pendaftaran/index', [
                'title' => $title,
                'pendaftaranData' => [
                    'data' => [],
                    'current_page' => 1,
                    'last_page' => 1,
                    'per_page' => 50,
                    'total' => 0,
                ],
                'poliOptions' => $poliList,
                'dokterOptions' => $dokterList,
                'filters' => [
                    'tanggal_awal' => '',
                    'tanggal_akhir' => '',
                    'search' => '',
                    'filter_poli' => '',
                    'filter_dokter' => '',
                    'per_page' => 50,
                ],
            ]);
        }

        $search = $request->get('search', '');
        $perPage = $request->get('per_page', 50);
        $tanggalAwal = $request->get('tanggal_awal', '');
        $tanggalAkhir = $request->get('tanggal_akhir', '');
        $filterPoli = $request->get('filter_poli', '');
        $filterDokter = $request->get('filter_dokter', '');

        $query = Pendaftaran::with(
            'poli',
            'dokter.namauser',
            'pasien',
            'penjamin',
            'so_perawat',
            'soap_dokter',
            'pelayanan_statuses',
            'apoteks'
        );

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('nomor_register', 'like', "%{$search}%")
                    ->orWhereHas('pasien', function ($pq) use ($search) {
                        $pq->where('no_rm', 'like', "%{$search}%")
                            ->orWhere('nama', 'like', "%{$search}%");
                    });
            });
        }

        if ($tanggalAwal) {
            $query->whereDate('tanggal_kujungan', '>=', $tanggalAwal);
        }
        if ($tanggalAkhir) {
            $query->whereDate('tanggal_kujungan', '<=', $tanggalAkhir);
        }

        if ($filterPoli) {
            $query->where('poli_id', $filterPoli);
        }

        if ($filterDokter) {
            $query->where('dokter_id', $filterDokter);
        }

        $query->orderBy('tanggal_kujungan', 'asc')
            ->orderBy('nomor_register', 'asc');

        $data = $query->paginate($perPage);

        $poliList = DB::table('polis')->select('id', 'nama')->orderBy('nama')->get();
        $dokterList = DB::table('dokters')
            ->join('users', 'dokters.users', '=', 'users.id')
            ->select('dokters.id', 'users.name as nama')
            ->orderBy('users.name')
            ->get();

        return Inertia::render('module/laporan/pendaftaran/index', [
            'title' => $title,
            'pendaftaranData' => $data,
            'poliOptions' => $poliList,
            'dokterOptions' => $dokterList,
            'filters' => [
                'tanggal_awal' => $tanggalAwal,
                'tanggal_akhir' => $tanggalAkhir,
                'search' => $search,
                'filter_poli' => $filterPoli,
                'filter_dokter' => $filterDokter,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function pendataan_trend_pendaftaran(Request $request)
    {
        $title = 'Trend Pendaftaran';
        $load = $request->get('load', 0);

        // Jika tidak ada flag load, return tanpa data
        if (! $load) {
            $poliList = DB::table('polis')->select('id', 'nama')->orderBy('nama')->get();

            return Inertia::render('module/laporan/trend-pendaftaran/index', [
                'title' => $title,
                'trendData' => [
                    'data' => [],
                    'current_page' => 1,
                    'last_page' => 1,
                    'per_page' => 50,
                    'total' => 0,
                ],
                'poliOptions' => $poliList,
                'filters' => [],
            ]);
        }

        // Ambil filter dari request
        $search = $request->get('search', '');
        $perPage = $request->get('per_page', 50);
        $tanggalAwal = $request->get('tanggal_awal', '');
        $tanggalAkhir = $request->get('tanggal_akhir', '');
        $filterPoli = $request->get('filter_poli', '');

        // Query dengan filter
        $query = Pendaftaran::with(
            'poli',
            'dokter.namauser',
            'pasien',
            'penjamin',
            'so_perawat',
            'soap_dokter',
            'pelayanan_statuses',
            'apoteks'
        );

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('nomor_register', 'like', "%{$search}%")
                    ->orWhereHas('pasien', function ($pq) use ($search) {
                        $pq->where('no_rm', 'like', "%{$search}%")
                            ->orWhere('nama', 'like', "%{$search}%");
                    });
            });
        }

        if ($tanggalAwal) {
            $query->whereDate('tanggal_kujungan', '>=', $tanggalAwal);
        }
        if ($tanggalAkhir) {
            $query->whereDate('tanggal_kujungan', '<=', $tanggalAkhir);
        }
        if ($filterPoli) {
            $query->where('poli_id', $filterPoli);
        }

        $query->orderBy('tanggal_kujungan', 'desc');

        $data = $query->paginate($perPage);

        $poliList = DB::table('polis')->select('id', 'nama')->orderBy('nama')->get();

        return Inertia::render('module/laporan/trend-pendaftaran/index', [
            'title' => $title,
            'trendData' => $data,
            'poliOptions' => $poliList,
            'filters' => [
                'tanggal_awal' => $tanggalAwal,
                'tanggal_akhir' => $tanggalAkhir,
                'search' => $search,
                'filter_poli' => $filterPoli,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function export_pendaftaran(Request $request)
    {
        $tanggalAwal = $request->input('tanggal_awal', '');
        $tanggalAkhir = $request->input('tanggal_akhir', '');
        $search = $request->input('search', '');
        $filterPoli = $request->input('filter_poli', '');
        $filterDokter = $request->input('filter_dokter', '');

        $query = Pendaftaran::with(
            'poli',
            'dokter.namauser',
            'pasien',
            'penjamin',
            'so_perawat',
            'soap_dokter',
            'pelayanan_statuses',
            'apoteks'
        );

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('nomor_register', 'like', "%{$search}%")
                    ->orWhereHas('pasien', function ($pq) use ($search) {
                        $pq->where('no_rm', 'like', "%{$search}%")
                            ->orWhere('nama', 'like', "%{$search}%");
                    });
            });
        }

        if ($tanggalAwal) {
            $query->whereDate('tanggal_kujungan', '>=', $tanggalAwal);
        }
        if ($tanggalAkhir) {
            $query->whereDate('tanggal_kujungan', '<=', $tanggalAkhir);
        }
        if ($filterPoli) {
            $query->where('poli_id', $filterPoli);
        }
        if ($filterDokter) {
            $query->where('dokter_id', $filterDokter);
        }

        $query->orderBy('tanggal_kujungan', 'desc');

        $data = $query->get();

        $poliNama = $filterPoli ? DB::table('polis')->where('id', $filterPoli)->value('nama') : null;
        $dokterNama = $filterDokter ? DB::table('dokters')
            ->join('users', 'dokters.users', '=', 'users.id')
            ->where('dokters.id', $filterDokter)
            ->value('users.name') : null;

        $headers = ['No', 'No RM', 'Nama', 'No Rawat', 'JK', 'Tanggal', 'Jam', 'Poli', 'Dokter', 'Penjamin', 'Antrian', 'Perawat Tgl', 'Perawat Jam', 'Panggil Dokter Tgl', 'Panggil Dokter Jam', 'Dokter Tgl', 'Dokter Jam', 'Apotek Tgl', 'Apotek Jam'];

        $toParts = function ($val) {
            if (! $val) {
                return ['-', '-'];
            }
            $s = (string) $val;
            $date = '';
            $time = '';

            if (strpos($s, 'T') !== false) {
                [$d, $t] = explode('T', $s, 2);
                $date = substr($d, 0, 10);
                $time = substr($t, 0, 5);
            } elseif (strpos($s, ' ') !== false) {
                [$d, $t] = explode(' ', $s, 2);
                $date = substr($d, 0, 10);
                $time = substr($t, 0, 5);
            } else {
                $date = substr($s, 0, 10);
            }

            if ($date && $date !== '-' && strlen($date) === 10) {
                try {
                    $dt = new \DateTime($date);
                    $date = $dt->format('d/m/Y');
                } catch (\Exception $e) {
                }
            }

            return [$date ?: '-', $time ?: '-'];
        };

        // Rows dengan nomor urut
        $rows = $data->map(function ($item, $index) use ($toParts) {
            $pasien = $item->pasien;
            [$tanggal, $jam] = $toParts($item->tanggal_kujungan);
            [$perawatTgl, $perawatJam] = $toParts(optional($item->so_perawat)->created_at);
            [$panggilTgl, $panggilJam] = $toParts(optional($item->pelayanan_statuses)->waktu_panggil_dokter);
            [$dokterTgl, $dokterJam] = $toParts(optional($item->soap_dokter)->created_at);
            $firstApotek = $item->apoteks ? $item->apoteks->first() : null;
            [$apotekTgl, $apotekJam] = $toParts(optional($firstApotek)->created_at);

            // Map jenis kelamin: 1 = Laki-laki, 2 = Perempuan
            $jenisKelamin = '-';
            if ($pasien->seks) {
                $seks = strtolower(trim($pasien->seks));
                if ($seks === '1' || $seks === 'l' || $seks === 'laki-laki' || $seks === 'laki laki') {
                    $jenisKelamin = 'Laki-laki';
                } elseif ($seks === '2' || $seks === 'p' || $seks === 'perempuan') {
                    $jenisKelamin = 'Perempuan';
                } else {
                    $jenisKelamin = $pasien->seks;
                }
            }

            return [
                $index + 1,
                $pasien->no_rm ?? '-',
                $pasien->nama ?? '-',
                $item->nomor_register ?? '-',
                $jenisKelamin,
                $tanggal,
                $jam,
                $item->poli->nama ?? '-',
                $item->dokter->namauser->name ?? $item->dokter->nama ?? '-',
                $item->penjamin->nama ?? '-',
                $item->antrian ?? '-',
                $perawatTgl,
                $perawatJam,
                $panggilTgl,
                $panggilJam,
                $dokterTgl,
                $dokterJam,
                $apotekTgl,
                $apotekJam,
            ];
        })->toArray();

        $filename = 'laporan_pendaftaran_'.($tanggalAwal ?: now()->format('Y-m-d')).'_'.($tanggalAkhir ?: now()->format('Y-m-d')).'.xlsx';

        return Excel::download(new PendaftaranExport($headers, $rows, $tanggalAwal, $tanggalAkhir, $poliNama, $dokterNama), $filename);
    }

    public function pendataan_dokter(Request $request)
    {
        $title = 'Data Pemeriksaan Dokter';
        $load = $request->get('load', 0);

        $search = $request->get('search', '');
        $tanggalAwal = $request->get('date_start', '');
        $tanggalAkhir = $request->get('date_end', '');
        $filterPoli = $request->get('filter_poli', '');
        $filterDokter = $request->get('filter_dokter', '');
        $perPage = $request->get('per_page', 50);

        $paginatedData = [
            'data' => [],
            'current_page' => 1,
            'last_page' => 1,
            'per_page' => $perPage,
            'total' => 0,
        ];

        $poliOptions = Poli::select('id', 'nama')->orderBy('nama')->get();
        $dokterOptions = Dokter::with('namauser:id,name')
            ->select('id', 'users')
            ->get()
            ->map(function ($d) {
                return [
                    'id' => $d->id,
                    'nama' => $d->namauser->name ?? '-',
                ];
            });

        if ($load == 1) {
            $query = Pendaftaran::with([
                'poli',
                'dokter.namauser',
                'pasien',
                'penjamin',
                'soap_dokter.gcs_kesadaran',
                'soap_dokter.gcs_eye',
                'soap_dokter.gcs_verbal',
                'soap_dokter.gcs_motorik',
            ])->whereHas('soap_dokter');

            if ($tanggalAwal) {
                $query->whereDate('tanggal_kujungan', '>=', $tanggalAwal);
            }
            if ($tanggalAkhir) {
                $query->whereDate('tanggal_kujungan', '<=', $tanggalAkhir);
            }

            if ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('nomor_rm', 'like', "%{$search}%")
                        ->orWhere('nomor_register', 'like', "%{$search}%")
                        ->orWhereHas('pasien', function ($q2) use ($search) {
                            $q2->where('nama', 'like', "%{$search}%");
                        });
                });
            }

            if ($filterPoli) {
                $query->where('poli_id', $filterPoli);
            }

            if ($filterDokter) {
                $query->where('dokter_id', $filterDokter);
            }

            $paginated = $query->orderBy('tanggal_kujungan', 'desc')->paginate($perPage);

            $paginatedData = [
                'data' => $paginated->items(),
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
            ];
        }

        return Inertia::render('module/laporan/dokter/index', [
            'title' => $title,
            'paginatedData' => $paginatedData,
            'poliOptions' => $poliOptions,
            'dokterOptions' => $dokterOptions,
            'filters' => [
                'search' => $search,
                'date_start' => $tanggalAwal,
                'date_end' => $tanggalAkhir,
                'filter_poli' => $filterPoli,
                'filter_dokter' => $filterDokter,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function export_dokter(Request $request)
    {
        $search = $request->input('search', '');
        $tanggalAwal = $request->input('tanggal_awal', '');
        $tanggalAkhir = $request->input('tanggal_akhir', '');
        $filterPoli = $request->input('poli', '');
        $filterDokter = $request->input('dokter', '');

        $query = Pendaftaran::with([
            'poli',
            'dokter.namauser',
            'pasien',
            'penjamin',
            'soap_dokter.gcs_eye',
            'soap_dokter.gcs_verbal',
            'soap_dokter.gcs_motorik',
        ])->whereHas('soap_dokter');

        if ($tanggalAwal) {
            $query->whereDate('tanggal_kujungan', '>=', $tanggalAwal);
        }
        if ($tanggalAkhir) {
            $query->whereDate('tanggal_kujungan', '<=', $tanggalAkhir);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('nomor_rm', 'like', "%{$search}%")
                    ->orWhere('nomor_register', 'like', "%{$search}%")
                    ->orWhereHas('pasien', function ($q2) use ($search) {
                        $q2->where('nama', 'like', "%{$search}%");
                    });
            });
        }

        if ($filterPoli) {
            $query->where('poli_id', $filterPoli);
        }

        if ($filterDokter) {
            $query->where('dokter_id', $filterDokter);
        }

        $data = $query->orderBy('tanggal_kujungan', 'desc')->get();

        $poliNama = $filterPoli ? (Poli::find($filterPoli)->nama ?? '') : '';
        $dokterNama = $filterDokter ? (Dokter::with('namauser')->find($filterDokter)->namauser->name ?? '') : '';

        $headers = ['No RM', 'Nama', 'No Rawat', 'JK', 'Tanggal', 'Jam', 'Poli', 'Dokter', 'Penjamin', 'Tensi', 'Sistol', 'Distol', 'Suhu', 'Nadi', 'RR', 'SpO2', 'Tinggi', 'Berat', 'Lingkar Perut', 'BMI', 'Status BMI', 'Kesadaran', 'GCS Eye', 'GCS Verbal', 'GCS Motorik', 'HTT', 'Assessment', 'Plan', 'Expertise', 'Evaluasi'];

        $rows = [];
        foreach ($data as $it) {
            $noRm = $it->nomor_rm ?? $it->pasien->no_rm ?? '-';
            $nama = $it->pasien->nama ?? '-';
            $noRawat = $it->nomor_register ?? '-';
            $jk = $this->formatGender($it->pasien->seks ?? null);
            $src = $it->tanggal_kujungan ?? $it->created_at ?? '';
            $s = (string) $src;
            $tanggal = '';
            $jam = '';
            if ($s) {
                if (strpos($s, 'T') !== false) {
                    [$d, $t] = explode('T', $s, 2);
                    $tanggal = substr($d, 0, 10);
                    $jam = substr((string) $t, 0, 5);
                } elseif (strpos($s, ' ') !== false) {
                    [$d, $t] = explode(' ', $s, 2);
                    $tanggal = substr($d, 0, 10);
                    $jam = substr((string) $t, 0, 5);
                } else {
                    $tanggal = substr($s, 0, 10);
                }
            }
            $poli = $it->poli->nama ?? '-';
            $dokter = $it->dokter->namauser->name ?? $it->dokter->nama ?? $it->dokter->name ?? '-';
            $penjamin = $it->penjamin->nama ?? '-';
            $soap = $it->soap_dokter ?? null;

            $rows[] = [
                $noRm,
                $nama,
                $noRawat,
                $jk,
                $tanggal,
                $jam,
                $poli,
                $dokter,
                $penjamin,
                $soap->tensi ?? '',
                $soap->sistol ?? '',
                $soap->distol ?? '',
                $soap->suhu ?? '',
                $soap->nadi ?? '',
                $soap->rr ?? '',
                $soap->spo2 ?? '',
                $soap->tinggi ?? '',
                $soap->berat ?? '',
                $soap->lingkar_perut ?? '',
                $soap->nilai_bmi ?? '',
                $soap->status_bmi ?? '',
                $soap->kesadaran ?? '',
                $soap->gcs_eye->nama ?? $soap->eye ?? '',
                $soap->gcs_verbal->nama ?? $soap->verbal ?? '',
                $soap->gcs_motorik->nama ?? $soap->motorik ?? '',
                $this->htmlToPlain($soap->htt ?? ''),
                $this->htmlToPlain($soap->assesmen ?? ''),
                $this->htmlToPlain($soap->plan ?? ''),
                $this->htmlToPlain($soap->expertise ?? ''),
                $this->htmlToPlain($soap->evaluasi ?? ''),
            ];
        }

        $filename = 'laporan_pelayanan_dokter_'.($tanggalAwal ?: now()->format('Y-m-d')).'_'.($tanggalAkhir ?: now()->format('Y-m-d')).'.xlsx';

        return Excel::download(new DokterExport($headers, $rows, $tanggalAwal, $tanggalAkhir, $poliNama, $dokterNama, $search), $filename);
    }

    public function pendataan_perawat(Request $request)
    {
        $title = 'Data Pemeriksaan Perawat';
        $load = $request->get('load', 0);

        $search = $request->get('search', '');
        $tanggalAwal = $request->get('date_start', '');
        $tanggalAkhir = $request->get('date_end', '');
        $filterPoli = $request->get('filter_poli', '');
        $filterPerawat = $request->get('filter_perawat', '');
        $perPage = $request->get('per_page', 50);

        $paginatedData = [
            'data' => [],
            'current_page' => 1,
            'last_page' => 1,
            'per_page' => $perPage,
            'total' => 0,
        ];

        $poliOptions = Poli::select('id', 'nama')->orderBy('nama')->get();

        $perawatOptions = DB::table('pelayanan_so_perawats')
            ->select('user_input')
            ->whereNotNull('user_input')
            ->where('user_input', '!=', '')
            ->groupBy('user_input')
            ->orderBy('user_input')
            ->get()
            ->map(function ($item) {
                return ['nama' => $item->user_input];
            });

        if ($load == 1) {
            $query = Pendaftaran::with([
                'poli',
                'dokter.namauser',
                'pasien',
                'penjamin',
                'so_perawat.alergi_keterangan',
                'so_perawat.gcs_eye',
                'so_perawat.gcs_verbal',
                'so_perawat.gcs_motorik',
                'so_perawat.gcs_kesadaran',
            ])->whereHas('so_perawat');

            if ($tanggalAwal) {
                $query->whereDate('tanggal_kujungan', '>=', $tanggalAwal);
            }
            if ($tanggalAkhir) {
                $query->whereDate('tanggal_kujungan', '<=', $tanggalAkhir);
            }

            if ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('nomor_rm', 'like', "%{$search}%")
                        ->orWhere('nomor_register', 'like', "%{$search}%")
                        ->orWhereHas('pasien', function ($q2) use ($search) {
                            $q2->where('nama', 'like', "%{$search}%");
                        });
                });
            }

            if ($filterPoli) {
                $query->where('poli_id', $filterPoli);
            }

            if ($filterPerawat) {
                $query->whereHas('so_perawat', function ($q) use ($filterPerawat) {
                    $q->where('user_input', $filterPerawat);
                });
            }

            $paginated = $query->orderBy('tanggal_kujungan', 'desc')->paginate($perPage);

            $paginatedData = [
                'data' => $paginated->items(),
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
            ];
        }

        return Inertia::render('module/laporan/perawat/index', [
            'title' => $title,
            'paginatedData' => $paginatedData,
            'poliOptions' => $poliOptions,
            'perawatOptions' => $perawatOptions,
            'filters' => [
                'search' => $search,
                'date_start' => $tanggalAwal,
                'date_end' => $tanggalAkhir,
                'filter_poli' => $filterPoli,
                'filter_perawat' => $filterPerawat,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function export_perawat(Request $request)
    {
        $search = $request->input('search', '');
        $tanggalAwal = $request->input('tanggal_awal', '');
        $tanggalAkhir = $request->input('tanggal_akhir', '');
        $filterPoli = $request->input('poli', '');
        $filterPerawat = $request->input('perawat', '');

        $query = Pendaftaran::with([
            'poli',
            'dokter.namauser',
            'pasien',
            'penjamin',
            'so_perawat.gcs_eye',
            'so_perawat.gcs_verbal',
            'so_perawat.gcs_motorik',
        ])->whereHas('so_perawat');

        if ($tanggalAwal) {
            $query->whereDate('tanggal_kujungan', '>=', $tanggalAwal);
        }
        if ($tanggalAkhir) {
            $query->whereDate('tanggal_kujungan', '<=', $tanggalAkhir);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('nomor_rm', 'like', "%{$search}%")
                    ->orWhere('nomor_register', 'like', "%{$search}%")
                    ->orWhereHas('pasien', function ($q2) use ($search) {
                        $q2->where('nama', 'like', "%{$search}%");
                    });
            });
        }

        if ($filterPoli) {
            $query->where('poli_id', $filterPoli);
        }

        if ($filterPerawat) {
            $query->whereHas('so_perawat', function ($q) use ($filterPerawat) {
                $q->where('user_input', $filterPerawat);
            });
        }

        $data = $query->orderBy('tanggal_kujungan', 'desc')->get();

        $poliNama = $filterPoli ? (Poli::find($filterPoli)->nama ?? '') : '';
        $perawatNama = $filterPerawat ?? '';

        $headers = ['No RM', 'Nama', 'No Rawat', 'JK', 'Tanggal', 'Jam', 'Poli', 'Perawat', 'Penjamin', 'Tensi', 'Sistol', 'Distol', 'Suhu', 'Nadi', 'RR', 'SpO2', 'Tinggi', 'Berat', 'Jenis Alergi', 'Alergi', 'Kesadaran', 'GCS Eye', 'GCS Verbal', 'GCS Motorik', 'Catatan'];

        $rows = [];
        foreach ($data as $it) {
            $noRm = $it->nomor_rm ?? $it->pasien->no_rm ?? '-';
            $nama = $it->pasien->nama ?? '-';
            $noRawat = $it->nomor_register ?? '-';
            $jk = $this->formatGender($it->pasien->seks ?? null);
            $src = $it->tanggal_kujungan ?? $it->created_at ?? '';
            $s = (string) $src;
            $tanggal = '';
            $jam = '';
            if ($s) {
                if (strpos($s, 'T') !== false) {
                    [$d, $t] = explode('T', $s, 2);
                    $tanggal = substr($d, 0, 10);
                    $jam = substr((string) $t, 0, 5);
                } elseif (strpos($s, ' ') !== false) {
                    [$d, $t] = explode(' ', $s, 2);
                    $tanggal = substr($d, 0, 10);
                    $jam = substr((string) $t, 0, 5);
                } else {
                    $tanggal = substr($s, 0, 10);
                }
            }
            $poli = $it->poli->nama ?? '-';
            $perawat = $it->so_perawat->user_input ?? '-';
            $penjamin = $it->penjamin->nama ?? '-';
            $so = $it->so_perawat ?? null;

            $rows[] = [
                $noRm,
                $nama,
                $noRawat,
                $jk,
                $tanggal,
                $jam,
                $poli,
                $perawat,
                $penjamin,
                $so->tensi ?? '',
                $so->sistol ?? '',
                $so->distol ?? '',
                $so->suhu ?? '',
                $so->nadi ?? '',
                $so->rr ?? '',
                $so->spo2 ?? '',
                $so->tinggi ?? '',
                $so->berat ?? '',
                $this->formatAlergi($so->jenis_alergi ?? ''),
                $this->formatAlergi($so->alergi ?? ''),
                $so->kesadaran ?? '',
                ($so->gcs_eye->nama ?? $so->eye ?? ''),
                ($so->gcs_verbal->nama ?? $so->verbal ?? ''),
                ($so->gcs_motorik->nama ?? $so->motorik ?? ''),
                $so->summernote ?? '',
            ];
        }

        $filename = 'laporan_pelayanan_perawat_'.($tanggalAwal ?: now()->format('Y-m-d')).'_'.($tanggalAkhir ?: now()->format('Y-m-d')).'.xlsx';

        return Excel::download(new PerawatExport($headers, $rows, $tanggalAwal, $tanggalAkhir, $poliNama, $perawatNama, $search), $filename);
    }

    public function laporan_stok_penyesuaian()
    {
        $title = 'Laporan Selisih Mutasi & Penyesuaian';
        $data = Stok_Penyesuaian::all();

        return Inertia::render('module/laporan/stok_penyesuaian/index', [
            'title' => $title,
            'data' => $data,
        ]);
    }

    public function export_stok_penyesuaian(Request $request)
    {
        $data = json_decode($request->input('data'), true);
        $tanggal_awal = $request->input('tanggal_awal');
        $tanggal_akhir = $request->input('tanggal_akhir');
        $obat = $request->input('obat');
        $jenis = $request->input('jenis');
        $tipe = $request->input('tipe');

        if (! is_array($data)) {
            $query = Stok_Penyesuaian::query();
            if ($tanggal_awal) {
                $query->whereDate('created_at', '>=', $tanggal_awal);
            }
            if ($tanggal_akhir) {
                $query->whereDate('created_at', '<=', $tanggal_akhir);
            }
            if ($obat) {
                $query->where('nama_obat', $obat);
            }
            if ($jenis) {
                $query->where('jenis_penyesuaian', $jenis);
            }
            if ($tipe) {
                $query->where(function ($q) use ($tipe) {
                    $q->where('jenis_gudang', $tipe);
                });
            }
            $data = $query->get()->toArray();
        }

        $payload = array_map(function ($item) {
            $source = $item['tanggal'] ?? ($item['created_at'] ?? '');
            $s = (string) $source;
            $tanggal = '';
            $jam = '';
            if ($s !== '') {
                if (strpos($s, 'T') !== false) {
                    [$d, $t] = explode('T', $s, 2);
                    $tanggal = substr($d, 0, 10);
                    $jam = substr((string) $t, 0, 5);
                } elseif (strpos($s, ' ') !== false) {
                    [$d, $t] = explode(' ', $s, 2);
                    $tanggal = substr($d, 0, 10);
                    $jam = substr((string) $t, 0, 5);
                } else {
                    $tanggal = substr($s, 0, 10);
                }
            }
            $item['tanggal'] = $tanggal;
            $item['jam'] = isset($item['jam']) ? substr((string) $item['jam'], 0, 5) : $jam;

            return $item;
        }, $data);

        $filename = 'laporan_selisih_mutasi_penyesuaian_'.($tanggal_awal ?: now()->format('Y-m-d')).'_'.($tanggal_akhir ?: now()->format('Y-m-d')).'.xlsx';

        return Excel::download(new StokPenyesuaianExport($payload), $filename);
    }

    public function stok_opname()
    {
        $title = 'Laporan Stok Opname';
        $data = collect();

        return Inertia::render('module/laporan/stok_opname/index', [
            'title' => $title,
            'data' => $data,
        ]);
    }

    public function apotek(Request $request)
    {
        $title = 'Data Lunas Apotek';

        $tanggalAwal = $request->get('tanggal_awal', '');
        $tanggalAkhir = $request->get('tanggal_akhir', '');
        $filterPoli = $request->get('filter_poli', '');

        $hasFilter = $tanggalAwal || $tanggalAkhir || $filterPoli;

        $allApoteks = Apotek::all();

        $poliList = $allApoteks->pluck('poli')->filter()->unique()->sort()->values();

        if (! $hasFilter) {
            return Inertia::render('module/laporan/apotek/index', [
                'title' => $title,
                'header' => [],
                'poliList' => $poliList,
            ]);
        }

        $query = Apotek::with('detail_obat');

        if ($tanggalAwal) {
            $query->whereDate('tanggal', '>=', $tanggalAwal);
        }
        if ($tanggalAkhir) {
            $query->whereDate('tanggal', '<=', $tanggalAkhir);
        }

        if ($filterPoli) {
            $query->where('poli', $filterPoli);
        }

        $apoteks = $query->get();

        $header = $apoteks->map(function ($a) {
            $tanggalFull = $a->tanggal;
            if ($a->created_at) {
                $jamPart = $a->created_at->format('H:i:s');
                $tanggalFull = $a->tanggal.' '.$jamPart;
            }

            return [
                'id' => $a->id,
                'kode_faktur' => $a->kode_faktur,
                'no_rm' => $a->no_rm,
                'no_rawat' => $a->no_rawat,
                'nama' => $a->nama,
                'tanggal' => $tanggalFull,
                'poli' => $a->poli,
                'dokter' => $a->dokter,
                'penjamin' => $a->penjamin,
                'user_input_name' => '-',
                'apotek_lunas' => collect($a->detail_obat)->map(function ($d) {
                    return [
                        'nama_obat_tindakan' => $d->nama_obat_alkes ?? '-',
                        'harga_obat_tindakan' => $d->harga ?? 0,
                        'qty' => $d->qty ?? 0,
                        'total_sementara' => $d->total ?? 0,
                    ];
                })->values()->all(),
            ];
        })->values();

        return Inertia::render('module/laporan/apotek/index', [
            'title' => $title,
            'header' => $header,
            'poliList' => $poliList,
        ]);
    }

    public function export_apotek(Request $request)
    {
        $tanggal_awal = $request->input('tanggal_awal', '');
        $tanggal_akhir = $request->input('tanggal_akhir', '');
        $filter_poli = $request->input('filter_poli', '');
        
        // Optimasi: Query ulang data ke database agar export lebih stabil (tidak tergantung data dari frontend)
        $query = Apotek::with('detail_obat');
        if ($tanggal_awal) {
            $query->whereDate('tanggal', '>=', $tanggal_awal);
        }
        if ($tanggal_akhir) {
            $query->whereDate('tanggal', '<=', $tanggal_akhir);
        }
        if ($filter_poli) {
            $query->where('poli', $filter_poli);
        }
        
        $apoteks = $query->get();
        
        $headers = ['No', 'Kode Faktur', 'No RM', 'No Rawat', 'Nama', 'Nama Obat/Alkes', 'Harga', 'Qty', 'Total', 'Poli', 'Dokter', 'Penjamin', 'Tanggal', 'Jam', 'Petugas'];
        
        $rows = [];
        $no = 1;
        foreach ($apoteks as $a) {
            $tanggal = $a->tanggal ?? '-';
            $jam = $a->created_at ? $a->created_at->format('H:i') : '-';
            
            $details = $a->detail_obat ?? [];
            if (empty($details)) {
                $rows[] = [
                    $no++, $a->kode_faktur, $a->no_rm, $a->no_rawat, $a->nama,
                    '-', 0, 0, 0,
                    $a->poli, $a->dokter, $a->penjamin, $tanggal, $jam, '-'
                ];
            } else {
                foreach ($details as $d) {
                    $rows[] = [
                        $no++, 
                        $a->kode_faktur, 
                        $a->no_rm, 
                        $a->no_rawat, 
                        $a->nama,
                        $d->nama_obat_alkes ?? '-',
                        (float)($d->harga ?? 0),
                        (int)($d->qty ?? 0),
                        (float)($d->total ?? 0),
                        $a->poli, 
                        $a->dokter, 
                        $a->penjamin, 
                        $tanggal, 
                        $jam, 
                        '-'
                    ];
                }
            }
        }

        $filename = 'apotek_lunas_' . now()->format('Ymd_His') . '.xlsx';
        return Excel::download(new ApotekExport($headers, $rows, $tanggal_awal, $tanggal_akhir, $filter_poli), $filename);
    }

    // Data Lunas Kasir
    public function kasir(Request $request)
    {
        $title = 'Kasir Lunas';
        $load = $request->get('load', 0);

        $tanggalAwal = $request->get('tanggal_awal', '');
        $tanggalAkhir = $request->get('tanggal_akhir', '');
        $filterPoli = $request->get('filter_poli', '');
        $perPage = $request->get('per_page', 50);

        $hasFilter = $tanggalAwal || $tanggalAkhir || $filterPoli;

        $allKasir = Kasir::all();

        $poliList = $allKasir->pluck('poli')->filter()->unique()->sort()->values();

        if (! $hasFilter) {
            return Inertia::render('module/laporan/kasir/index', [
                'title' => $title,
                'kasirData' => [
                    'data' => [],
                    'current_page' => 1,
                    'last_page' => 1,
                    'per_page' => $perPage,
                    'total' => 0,
                ],
                'poliList' => $poliList,
                'filters' => [
                    'tanggal_awal' => '',
                    'tanggal_akhir' => '',
                    'filter_poli' => '',
                    'per_page' => $perPage,
                ],
            ]);
        }

        $query = Kasir::query();

        if ($tanggalAwal) {
            $query->whereDate('tanggal', '>=', $tanggalAwal);
        }
        if ($tanggalAkhir) {
            $query->whereDate('tanggal', '<=', $tanggalAkhir);
        }

        if ($filterPoli) {
            $query->where('poli', $filterPoli);
        }
        $query->orderBy('tanggal', 'desc');

        $data = $query->paginate($perPage);

        return Inertia::render('module/laporan/kasir/index', [
            'title' => $title,
            'kasirData' => $data,
            'poliList' => $poliList,
            'filters' => [
                'tanggal_awal' => $tanggalAwal,
                'tanggal_akhir' => $tanggalAkhir,
                'filter_poli' => $filterPoli,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function export_kasir(Request $request)
    {
        $tanggal_awal = $request->input('tanggal_awal');
        $tanggal_akhir = $request->input('tanggal_akhir');
        $filter_poli = $request->input('poli');

        $query = Kasir::query();

        if ($tanggal_awal) {
            $query->whereDate('tanggal', '>=', $tanggal_awal);
        }
        if ($tanggal_akhir) {
            $query->whereDate('tanggal', '<=', $tanggal_akhir);
        }

        if ($filter_poli) {
            $query->where('poli', $filter_poli);
        }

        $query->orderBy('tanggal', 'desc');

        $data = $query->get();

        $headers = [
            'No',
            'Invoice',
            'No RM',
            'No Rawat',
            'Nama',
            'Poli',
            'Dokter',
            'Penjamin',
            'Total',
            'Pembayaran',
            'Tanggal',
        ];

        $rows = [];
        $totalSum = 0;

        foreach ($data as $index => $it) {
            $penjaminText = $it->penjamin ?? '-';
            $paymentDisplay = '-';
            if (stripos($penjaminText, 'bpjs') !== false) {
                $paymentDisplay = 'BPJS';
            } elseif (stripos($penjaminText, 'umum') !== false) {
                $paymentDisplay = 'Umum';
            } elseif (stripos($penjaminText, 'asuransi') !== false) {
                $paymentDisplay = 'Asuransi';
            } elseif ($penjaminText !== '-') {
                $paymentDisplay = $penjaminText;
            }

            $total = $it->total ?? 0;
            $totalSum += (float) $total;

            $rows[] = [
                $index + 1,
                $it->kode_faktur ?? '-',
                $it->no_rm ?? '-',
                $it->no_rawat ?? '-',
                $it->nama ?? '-',
                $it->poli ?? '-',
                $it->dokter ?? '-',
                $it->penjamin ?? '-',
                'Rp '.number_format((float) $total, 0, ',', '.'),
                $paymentDisplay,
                $it->tanggal ? substr((string) $it->tanggal, 0, 10) : '-',
            ];
        }

        $rows[] = [
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            'TOTAL',
            'Rp '.number_format($totalSum, 0, ',', '.'),
            '',
            '',
        ];

        $filename = 'kasir_lunas_'.now()->format('Ymd_His').'.xlsx';

        return Excel::download(new KasirExport($headers, $rows, $tanggal_awal, $tanggal_akhir, $filter_poli), $filename);
    }

    public function kasir_detail_data(Request $request)
    {
        $kodeFaktur = $request->input('kode_faktur');

        if (! $kodeFaktur) {
            return response()->json(['data' => []]);
        }

        $details = Kasir_Detail::with('kasir')
            ->whereHas('kasir', function ($q) use ($kodeFaktur) {
                $q->where('kode_faktur', $kodeFaktur);
            })
            ->get();

        return response()->json(['data' => $details]);
    }

    public function top_icd10(Request $request)
    {
        $title = 'Laporan Top 10 ICD-10';

        $load = $request->input('load', 0);
        $search = $request->input('search', '');
        $tanggalAwal = $request->input('date_start', '');
        $tanggalAkhir = $request->input('date_end', '');
        $perPage = $request->input('per_page', 100);

        $paginatedData = [
            'data' => [],
            'current_page' => 1,
            'last_page' => 1,
            'per_page' => $perPage,
            'total' => 0,
        ];

        // ⚠️ PENTING: Only load data if load=1 (after filter applied)
        if ($load == 1) {
            $query = Pelayanan_Soap_Dokter_Icd::join('pendaftarans', 'pendaftarans.nomor_register', '=', 'pelayanan_soap_dokter_icds.no_rawat')
                ->whereNotNull('pelayanan_soap_dokter_icds.kode_icd10')
                ->where('pelayanan_soap_dokter_icds.kode_icd10', '!=', '');

            if ($tanggalAwal) {
                $query->whereDate('pendaftarans.tanggal_kujungan', '>=', $tanggalAwal);
            }
            if ($tanggalAkhir) {
                $query->whereDate('pendaftarans.tanggal_kujungan', '<=', $tanggalAkhir);
            }

            if ($search) {
                $query->where(function ($q) use ($search) {
                    if (preg_match('/^[A-Z]\d+/', $search)) {
                        $q->where('pelayanan_soap_dokter_icds.kode_icd10', '=', strtoupper($search));
                    } else {
                        $q->where('pelayanan_soap_dokter_icds.kode_icd10', 'like', "%{$search}%")
                            ->orWhere('pelayanan_soap_dokter_icds.nama_icd10', 'like', "%{$search}%");
                    }
                });
            }

            // PENTING: COUNT(DISTINCT no_rawat) untuk kunjungan unik (1 pasien bisa punya 2 ICD dalam 1 kunjungan)
            $query->select([
                'pelayanan_soap_dokter_icds.kode_icd10',
                'pelayanan_soap_dokter_icds.nama_icd10',
                DB::raw('COUNT(DISTINCT pelayanan_soap_dokter_icds.no_rawat) as jumlah_kunjungan'),
                DB::raw('COUNT(DISTINCT pendaftarans.nomor_rm) as jumlah_pasien'),
            ])
                ->groupBy('pelayanan_soap_dokter_icds.kode_icd10', 'pelayanan_soap_dokter_icds.nama_icd10')
                ->orderBy('jumlah_kunjungan', 'desc');

            $paginated = $query->paginate($perPage);

            $paginatedData = [
                'data' => $paginated->items(),
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
            ];
        }

        return Inertia::render('module/laporan/top-icd10/index', [
            'title' => $title,
            'paginatedData' => $paginatedData,
            'filters' => [
                'search' => $search,
                'date_start' => $tanggalAwal,
                'date_end' => $tanggalAkhir,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function export_top_icd10(Request $request)
    {
        // ⚠️ PENTING: Get filter dari request, BUKAN dari frontend JSON
        $search = $request->input('search', '');
        $tanggalAwal = $request->input('tanggal_awal', '');
        $tanggalAkhir = $request->input('tanggal_akhir', '');

        $query = Pelayanan_Soap_Dokter_Icd::join('pendaftarans', 'pendaftarans.nomor_register', '=', 'pelayanan_soap_dokter_icds.no_rawat')
            ->whereNotNull('pelayanan_soap_dokter_icds.kode_icd10')
            ->where('pelayanan_soap_dokter_icds.kode_icd10', '!=', '');

        if ($tanggalAwal) {
            $query->whereDate('pendaftarans.tanggal_kujungan', '>=', $tanggalAwal);
        }
        if ($tanggalAkhir) {
            $query->whereDate('pendaftarans.tanggal_kujungan', '<=', $tanggalAkhir);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                if (preg_match('/^[A-Z]\d+/', $search)) {
                    $q->where('pelayanan_soap_dokter_icds.kode_icd10', '=', strtoupper($search));
                } else {
                    $q->where('pelayanan_soap_dokter_icds.kode_icd10', 'like', "%{$search}%")
                        ->orWhere('pelayanan_soap_dokter_icds.nama_icd10', 'like', "%{$search}%");
                }
            });
        }

        // PENTING: COUNT(DISTINCT no_rawat) untuk kunjungan unik (1 pasien bisa punya 2 ICD dalam 1 kunjungan)
        $data = $query->select([
            'pelayanan_soap_dokter_icds.kode_icd10',
            'pelayanan_soap_dokter_icds.nama_icd10',
            DB::raw('COUNT(DISTINCT pelayanan_soap_dokter_icds.no_rawat) as jumlah_kunjungan'),
            DB::raw('COUNT(DISTINCT pendaftarans.nomor_rm) as jumlah_pasien'),
        ])
            ->groupBy('pelayanan_soap_dokter_icds.kode_icd10', 'pelayanan_soap_dokter_icds.nama_icd10')
            ->orderBy('jumlah_kunjungan', 'desc')
            ->get();

        $headers = ['No', 'Kode ICD-10', 'Nama Diagnosa', 'Jumlah Kunjungan', 'Jumlah Pasien'];

        $rows = $data->map(function ($item, $index) {
            return [
                $index + 1,
                $item->kode_icd10 ?? '-',
                $item->nama_icd10 ?? '-',
                $item->jumlah_kunjungan ?? 0,
                $item->jumlah_pasien ?? 0,
            ];
        })->toArray();

        $filename = 'laporan_top_icd10_'.($tanggalAwal ?: now()->format('Y-m-d')).'_'.($tanggalAkhir ?: now()->format('Y-m-d')).'.xlsx';

        // ⚠️ Gunakan TopIcd10Export template
        return Excel::download(new TopIcd10Export($headers, $rows, $tanggalAwal, $tanggalAkhir, $search), $filename);
    }

    private function formatRupiah($amount)
    {
        return 'Rp '.number_format($amount, 0, ',', '.');
    }

    // Laporan Pembelian (header only)
    public function pembelian(Request $request)
    {
        $title = 'Laporan Pembelian';

        $tanggalAwal = $request->get('tanggal_awal', '');
        $tanggalAkhir = $request->get('tanggal_akhir', '');
        $filterJenis = $request->get('filter_jenis', '');
        $filterSupplier = $request->get('filter_supplier', '');
        $perPage = $request->get('per_page', 10);

        $hasFilter = $tanggalAwal || $tanggalAkhir || $filterJenis || $filterSupplier;

        $allPembelian = Pembelian::all();

        $jenisList = $allPembelian->pluck('jenis_pembelian')->filter()->unique()->sort()->values();

        $supplierList = $allPembelian->pluck('supplier')->filter()->unique()->sort()->values();

        if (! $hasFilter) {
            return Inertia::render('module/laporan/pembelian/index', [
                'title' => $title,
                'pembelianData' => [
                    'data' => [],
                    'current_page' => 1,
                    'last_page' => 1,
                    'per_page' => $perPage,
                    'total' => 0,
                ],
                'jenisList' => $jenisList,
                'supplierList' => $supplierList,
                'filters' => [
                    'tanggal_awal' => '',
                    'tanggal_akhir' => '',
                    'filter_jenis' => '',
                    'filter_supplier' => '',
                    'per_page' => $perPage,
                ],
            ]);
        }

        $query = Pembelian::query();

        if ($tanggalAwal) {
            $query->whereDate('tgl_pembelian', '>=', $tanggalAwal);
        }
        if ($tanggalAkhir) {
            $query->whereDate('tgl_pembelian', '<=', $tanggalAkhir);
        }

        if ($filterJenis) {
            $query->where('jenis_pembelian', $filterJenis);
        }

        if ($filterSupplier) {
            $query->where('supplier', $filterSupplier);
        }

        $query->orderBy('created_at', 'desc');

        $data = $query->paginate($perPage);

        $data->getCollection()->transform(function ($item) {
            $jenisMap = [
                'obat_klinik' => 'Obat Klinik',
                'obat' => 'Obat',
                'inventaris_klinik' => 'Inventaris Klinik',
                'inventaris' => 'Inventaris',
            ];
            $item->jenis_pembelian_formatted = $jenisMap[$item->jenis_pembelian] ?? $item->jenis_pembelian;

            $item->sub_total_formatted = 'Rp '.number_format((float) ($item->sub_total ?? 0), 0, ',', '.');
            $item->total_diskon_formatted = 'Rp '.number_format((float) ($item->total_diskon ?? 0), 0, ',', '.');
            $item->ppn_total_formatted = 'Rp '.number_format((float) ($item->ppn_total ?? 0), 0, ',', '.');
            $item->materai_formatted = 'Rp '.number_format((float) ($item->materai ?? 0), 0, ',', '.');
            $item->total_formatted = 'Rp '.number_format((float) ($item->total ?? 0), 0, ',', '.');

            $item->supplier_short = $item->supplier ? (strlen($item->supplier) > 10 ? substr($item->supplier, 0, 10).'...' : $item->supplier) : '-';

            return $item;
        });

        return Inertia::render('module/laporan/pembelian/index', [
            'title' => $title,
            'pembelianData' => $data,
            'jenisList' => $jenisList,
            'supplierList' => $supplierList,
            'filters' => [
                'tanggal_awal' => $tanggalAwal,
                'tanggal_akhir' => $tanggalAkhir,
                'filter_jenis' => $filterJenis,
                'filter_supplier' => $filterSupplier,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function export_pembelian(Request $request)
    {
        $tanggal_awal = $request->input('tanggal_awal');
        $tanggal_akhir = $request->input('tanggal_akhir');
        $filter_jenis = $request->input('jenis');
        $filter_supplier = $request->input('supplier');

        $query = Pembelian::query();

        if ($tanggal_awal) {
            $query->whereDate('tgl_pembelian', '>=', $tanggal_awal);
        }
        if ($tanggal_akhir) {
            $query->whereDate('tgl_pembelian', '<=', $tanggal_akhir);
        }

        if ($filter_jenis) {
            $query->where('jenis_pembelian', $filter_jenis);
        }

        if ($filter_supplier) {
            $query->where('supplier', $filter_supplier);
        }

        $query->orderBy('created_at', 'desc');

        $data = $query->get();

        $headers = ['No', 'Faktur', 'Jenis', 'Supplier', 'Sub Total', 'Diskon', 'PPN', 'Materai', 'Total', 'Tanggal'];

        $rows = [];
        $totalSubTotal = 0;
        $totalDiskon = 0;
        $totalPPN = 0;
        $totalMaterai = 0;
        $totalGrandTotal = 0;

        $jenisMap = [
            'obat_klinik' => 'Obat Klinik',
            'obat' => 'Obat',
            'inventaris_klinik' => 'Inventaris Klinik',
            'inventaris' => 'Inventaris',
        ];

        foreach ($data as $index => $it) {
            $subTotal = (float) ($it->sub_total ?? 0);
            $diskon = (float) ($it->total_diskon ?? 0);
            $ppn = (float) ($it->ppn_total ?? 0);
            $materai = (float) ($it->materai ?? 0);
            $total = (float) ($it->total ?? 0);

            $totalSubTotal += $subTotal;
            $totalDiskon += $diskon;
            $totalPPN += $ppn;
            $totalMaterai += $materai;
            $totalGrandTotal += $total;

            $rows[] = [
                $index + 1,
                $it->nomor_faktur ?? '-',
                $jenisMap[$it->jenis_pembelian] ?? $it->jenis_pembelian ?? '-',
                $it->supplier ?? '-',
                'Rp '.number_format($subTotal, 0, ',', '.'),
                'Rp '.number_format($diskon, 0, ',', '.'),
                'Rp '.number_format($ppn, 0, ',', '.'),
                'Rp '.number_format($materai, 0, ',', '.'),
                'Rp '.number_format($total, 0, ',', '.'),
                $it->tgl_pembelian ? substr((string) $it->tgl_pembelian, 0, 10) : ($it->created_at ? substr((string) $it->created_at, 0, 10) : '-'),
            ];
        }

        $rows[] = [
            '',
            '',
            '',
            'TOTAL',
            '',
            '',
            '',
            '',
            'Rp '.number_format($totalGrandTotal, 0, ',', '.'),
            '',
        ];

        $jenisDisplay = $filter_jenis ? ($jenisMap[$filter_jenis] ?? $filter_jenis) : 'Semua Jenis';

        $filename = 'laporan_pembelian_'.now()->format('Ymd_His').'.xlsx';

        return Excel::download(new \App\Exports\PembelianExport($headers, $rows, $tanggal_awal, $tanggal_akhir, $jenisDisplay, $filter_supplier), $filename);
    }

    public function export_trend_pendaftaran(Request $request)
    {
        $tanggalAwal = $request->input('tanggal_awal', '');
        $tanggalAkhir = $request->input('tanggal_akhir', '');
        $search = $request->input('search', '');
        $filterPoli = $request->input('filter_poli', '');

        $query = Pendaftaran::with('poli', 'dokter.namauser', 'pasien', 'penjamin');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('nomor_register', 'like', "%{$search}%")
                    ->orWhereHas('pasien', function ($pq) use ($search) {
                        $pq->where('no_rm', 'like', "%{$search}%")
                            ->orWhere('nama', 'like', "%{$search}%");
                    });
            });
        }

        if ($tanggalAwal) {
            $query->whereDate('tanggal_kujungan', '>=', $tanggalAwal);
        }
        if ($tanggalAkhir) {
            $query->whereDate('tanggal_kujungan', '<=', $tanggalAkhir);
        }
        if ($filterPoli) {
            $query->where('poli_id', $filterPoli);
        }

        $query->orderBy('tanggal_kujungan', 'desc');

        $data = $query->get();

        $poliNama = $filterPoli ? DB::table('polis')->where('id', $filterPoli)->value('nama') : null;

        $headers = ['No', 'Tanggal', 'Jam', 'No RM', 'Nama Pasien', 'No Rawat', 'Poli', 'Dokter', 'Penjamin', 'Antrian', 'Jenis Penjamin'];

        $rows = $data->map(function ($item, $index) {
            $tanggal = '-';
            $jam = '-';
            if ($item->tanggal_kujungan) {
                try {
                    $dt = new \DateTime($item->tanggal_kujungan);
                    $tanggal = $dt->format('d/m/Y');
                    $jam = $dt->format('H:i');
                } catch (\Exception $e) {
                    // Keep default
                }
            }

            $jenisPenjamin = '-';
            if ($item->status) {
                switch ($item->status) {
                    case '1':
                        $jenisPenjamin = 'Umum';
                        break;
                    case '2':
                        $jenisPenjamin = 'Asuransi';
                        break;
                    case '3':
                        $jenisPenjamin = 'BPJS/MJKN';
                        break;
                    default:
                        $jenisPenjamin = $item->status;
                }
            }

            return [
                $index + 1,
                $tanggal,
                $jam,
                $item->pasien->no_rm ?? '-',
                $item->pasien->nama ?? '-',
                $item->nomor_register ?? '-',
                $item->poli->nama ?? '-',
                $item->dokter->namauser->name ?? $item->dokter->nama ?? '-',
                $item->penjamin->nama ?? '-',
                $item->antrian ?? '-',
                $jenisPenjamin,
            ];
        })->toArray();

        $filename = 'trend_pendaftaran_'.($tanggalAwal ?: now()->format('Y-m-d')).'_'.($tanggalAkhir ?: now()->format('Y-m-d')).'.xlsx';

        return Excel::download(new GenericArrayExport($headers, $rows), $filename);
    }

    public function pengeluaran_barang()
    {
        $title = 'Laporan Pengeluaran Barang';
        $header = PengeluaranBarang::with(['supplier', 'items'])->orderByDesc('created_at')->get();

        return Inertia::render('module/laporan/pengeluaran-barang/index', [
            'title' => $title,
            'header' => $header,
        ]);
    }

    public function export_pengeluaran_barang(Request $request)
    {
        $data = json_decode($request->input('data'), true) ?: [];
        $tanggal_awal = $request->input('tanggal_awal');
        $tanggal_akhir = $request->input('tanggal_akhir');
        $jenis = $request->input('jenis');
        $supplier = $request->input('supplier');
        $kode = $request->input('kode');

        $headers = ['No', 'Kode Barang Keluar', 'Jenis Pengeluaran', 'Keterangan', 'Nama Pemeriksa', 'Nama approver', 'Tanggal Return', 'Supplier', 'Tanggal', 'Kode Obat/Alkes', 'Nama Obat/Alkes', 'Batch', 'Qty'];

        $rows = [];
        foreach ($data as $index => $it) {
            $rows[] = [
                $index + 1,
                $it['kode_barang_keluar'] ?? '-',
                $it['jenis_pengeluaran'] ?? '-',
                $it['keterangan'] ?? '-',
                $it['nama_pemeriksa'] ?? '-',
                $it['nama_approver'] ?? '-',
                $it['tanggal_return'] ?? '-',
                $it['supplier'] ?? '-',
                $it['created_at'] ?? '-',
                '',
                '',
                '',
                '',
            ];

            if (isset($it['items']) && is_array($it['items'])) {
                foreach ($it['items'] as $detail) {
                    $rows[] = [
                        '',
                        '',
                        '',
                        '',
                        '',
                        '',
                        '',
                        '',
                        '',
                        $detail['kode_obat_alkes'] ?? '-',
                        $detail['nama_obat_alkes'] ?? '-',
                        $detail['batch'] ?? '-',
                        $detail['qty'] ?? 0,
                    ];
                }
            }
        }

        $filename = 'laporan_pengeluaran_barang_'.now()->format('Ymd_His').'.xlsx';

        return Excel::download(new GenericArrayExport($headers, $rows), $filename);
    }
}
