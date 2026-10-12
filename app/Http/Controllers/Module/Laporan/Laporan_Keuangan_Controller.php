<?php

namespace App\Http\Controllers\Module\Laporan;

use App\Exports\KasHarianExport;
use App\Exports\KeuanganKlinikExport;
use App\Exports\PemasukanKlinikExport;
use App\Exports\PengeluaranKlinikExport;
use App\Http\Controllers\Controller;
use App\Models\Module\Kasir\Kasir;
use App\Models\Module\Pembelian\Pembelian;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;

class Laporan_Keuangan_Controller extends Controller
{
    public function kas_harian(Request $request)
    {
        $query = Kasir::query();

        if ($request->filled('tanggal_awal')) {
            $query->where('tanggal', '>=', $request->tanggal_awal);
        }

        if ($request->filled('tanggal_akhir')) {
            $query->where('tanggal', '<=', $request->tanggal_akhir);
        }

        if ($request->filled('penjamin')) {
            $query->where('penjamin', $request->penjamin);
        }

        if ($request->filled('dokter')) {
            $query->where('dokter', $request->dokter);
        }

        if ($request->filled('payment_method')) {
            $query->where('payment_method_1', $request->payment_method);
        }

        $hasFilter = $request->filled('tanggal_awal') ||
                     $request->filled('tanggal_akhir') ||
                     $request->filled('penjamin') ||
                     $request->filled('dokter') ||
                     $request->filled('payment_method');

        if (! $hasFilter) {
            $data = [];
            $paginatedData = null;
        } else {
            $query->orderBy('tanggal', 'desc');
            $paginatedData = $query->paginate(10)->withQueryString();
            $data = $paginatedData->items();
        }

        $penjaminList = Kasir::select('penjamin')->distinct()->whereNotNull('penjamin')->pluck('penjamin');
        $dokterList = Kasir::select('dokter')->distinct()->whereNotNull('dokter')->pluck('dokter');
        $paymentMethodList = Kasir::select('payment_method_1')->distinct()->whereNotNull('payment_method_1')->pluck('payment_method_1');

        return Inertia::render('module/laporan/keuangan/kas-harian/index', [
            'title' => 'Kas Harian',
            'data' => $data,
            'pagination' => $paginatedData,
            'filters' => [
                'tanggal_awal' => $request->tanggal_awal,
                'tanggal_akhir' => $request->tanggal_akhir,
                'penjamin' => $request->penjamin,
                'dokter' => $request->dokter,
                'payment_method' => $request->payment_method,
            ],
            'penjaminList' => $penjaminList,
            'dokterList' => $dokterList,
            'paymentMethodList' => $paymentMethodList,
        ]);
    }

    public function export_kas_harian(Request $request)
    {
        $query = Kasir::query();

        if ($request->filled('tanggal_awal')) {
            $query->where('tanggal', '>=', $request->tanggal_awal);
        }

        if ($request->filled('tanggal_akhir')) {
            $query->where('tanggal', '<=', $request->tanggal_akhir);
        }

        if ($request->filled('penjamin')) {
            $query->where('penjamin', $request->penjamin);
        }

        if ($request->filled('dokter')) {
            $query->where('dokter', $request->dokter);
        }

        if ($request->filled('payment_method')) {
            $query->where('payment_method_1', $request->payment_method);
        }

        $data = $query->orderBy('tanggal', 'desc')->get();

        $filterType = 'Harian';
        $filterValue = '';

        if ($request->filled('tanggal_awal') && $request->filled('tanggal_akhir')) {
            $filterType = 'Pilih Tanggal';
            $filterValue = $request->tanggal_awal.' s/d '.$request->tanggal_akhir;
        } elseif ($request->filled('tanggal_awal')) {
            $filterType = 'Pilih Tanggal';
            $filterValue = 'Dari '.$request->tanggal_awal;
        } elseif ($request->filled('tanggal_akhir')) {
            $filterType = 'Pilih Tanggal';
            $filterValue = 'Sampai '.$request->tanggal_akhir;
        }

        $filename = 'laporan_kas_harian_'.now()->format('Ymd_His').'.xlsx';

        return Excel::download(new KasHarianExport($data, $filterType, $filterValue), $filename);
    }

    public function pemasukan(Request $request)
    {
        $frekuensi = $request->input('frekuensi', 'harian');
        $tanggal = $request->input('tanggal');
        $bulan = $request->input('bulan');
        $tahun = $request->input('tahun');
        $shouldLoad = $request->boolean('load');

        $data = [];
        $summary = [];

        if ($shouldLoad) {
            $query = Kasir::query();

            if ($frekuensi === 'harian' && ! empty($tanggal)) {
                $query->where('tanggal', $tanggal);
            } elseif ($frekuensi === 'bulanan') {
                if (! empty($bulan) && ! empty($tahun)) {
                    $bulanPadded = str_pad($bulan, 2, '0', STR_PAD_LEFT);
                    $pattern = $tahun.'-'.$bulanPadded.'-%';
                    $query->where('tanggal', 'LIKE', $pattern);
                } elseif (! empty($tahun)) {
                    $query->where('tanggal', 'LIKE', $tahun.'-%');
                } elseif (! empty($bulan)) {
                    $bulanPadded = str_pad($bulan, 2, '0', STR_PAD_LEFT);
                    $query->where('tanggal', 'LIKE', '%-'.$bulanPadded.'-%');
                }
            }

            $allRecords = clone $query;
            $allKasirRecords = $allRecords->get();

            foreach ($allKasirRecords as $kasir) {
                $kategori = 'Pasien Umum';
                if ($kasir->penjamin) {
                    if (stripos($kasir->penjamin, 'umum') !== false || stripos($kasir->penjamin, 'pasien') !== false) {
                        $kategori = 'Pasien Umum';
                    } elseif (stripos($kasir->penjamin, 'asuransi') !== false) {
                        $kategori = 'Asuransi';
                    } elseif (stripos($kasir->penjamin, 'bpjs') !== false) {
                        $kategori = 'BPJS Kesehatan';
                    }
                }

                if (! isset($summary[$kategori])) {
                    $summary[$kategori] = 0;
                }
                $summary[$kategori] += $kasir->total ?? 0;
            }

            $kasirRecords = $query->paginate(10)->withQueryString();

            foreach ($kasirRecords as $kasir) {
                $kategori = 'Pasien Umum';
                if ($kasir->penjamin) {
                    if (stripos($kasir->penjamin, 'umum') !== false || stripos($kasir->penjamin, 'pasien') !== false) {
                        $kategori = 'Pasien Umum';
                    } elseif (stripos($kasir->penjamin, 'asuransi') !== false) {
                        $kategori = 'Asuransi';
                    } elseif (stripos($kasir->penjamin, 'bpjs') !== false) {
                        $kategori = 'BPJS Kesehatan';
                    }
                }

                $deskripsi = '-';
                if ($kasir->kode_faktur) {
                    if (strpos($kasir->kode_faktur, 'RSP') === 0) {
                        $deskripsi = 'Resep';
                    } elseif (strpos($kasir->kode_faktur, 'TND') === 0) {
                        $deskripsi = 'Tindakan';
                    } elseif (strpos($kasir->kode_faktur, 'BBS') === 0) {
                        $deskripsi = 'Beli Bebas';
                    } else {
                        $deskripsi = $kasir->jenis_perawatan ?? '-';
                    }
                }

                $data[] = [
                    'tanggal' => $kasir->tanggal,
                    'kategori' => $kategori,
                    'deskripsi' => $deskripsi,
                    'jumlah' => $kasir->total ?? 0,
                    'jenis_pembayaran' => $kasir->payment_method_1 ?? '-',
                    'keterangan' => $kasir->keterangan ?? '-',
                ];
            }
        }

        return Inertia::render('module/laporan/keuangan/pemasukan/index', [
            'title' => 'Pemasukan',
            'data' => $data,
            'summary' => $summary,
            'pagination' => $shouldLoad ? [
                'current_page' => $kasirRecords->currentPage(),
                'last_page' => $kasirRecords->lastPage(),
                'per_page' => $kasirRecords->perPage(),
                'total' => $kasirRecords->total(),
                'from' => $kasirRecords->firstItem(),
                'to' => $kasirRecords->lastItem(),
            ] : null,
            'filters' => [
                'frekuensi' => $frekuensi,
                'tanggal' => $tanggal,
                'bulan' => $bulan,
                'tahun' => $tahun,
            ],
        ]);
    }

    public function export_pemasukan(Request $request)
    {
        $frekuensi = $request->input('frekuensi', 'harian');
        $tanggal = $request->input('tanggal');
        $bulan = $request->input('bulan');
        $tahun = $request->input('tahun');

        $query = Kasir::query();

        if ($frekuensi === 'harian' && ! empty($tanggal)) {
            $query->where('tanggal', $tanggal);
        } elseif ($frekuensi === 'bulanan') {
            if (! empty($bulan) && ! empty($tahun)) {
                $bulanPadded = str_pad($bulan, 2, '0', STR_PAD_LEFT);
                $pattern = $tahun.'-'.$bulanPadded.'-%';
                $query->where('tanggal', 'LIKE', $pattern);
            } elseif (! empty($tahun)) {
                $query->where('tanggal', 'LIKE', $tahun.'-%');
            } elseif (! empty($bulan)) {
                $bulanPadded = str_pad($bulan, 2, '0', STR_PAD_LEFT);
                $query->where('tanggal', 'LIKE', '%-'.$bulanPadded.'-%');
            }
        }

        $kasirRecords = $query->get();
        $data = [];

        foreach ($kasirRecords as $kasir) {
            $kategori = 'Pasien Umum';
            if ($kasir->penjamin) {
                if (stripos($kasir->penjamin, 'umum') !== false || stripos($kasir->penjamin, 'pasien') !== false) {
                    $kategori = 'Pasien Umum';
                } elseif (stripos($kasir->penjamin, 'asuransi') !== false) {
                    $kategori = 'Asuransi';
                } elseif (stripos($kasir->penjamin, 'bpjs') !== false) {
                    $kategori = 'BPJS Kesehatan';
                }
            }

            $deskripsi = '-';
            if ($kasir->kode_faktur) {
                if (strpos($kasir->kode_faktur, 'RSP') === 0) {
                    $deskripsi = 'Resep';
                } elseif (strpos($kasir->kode_faktur, 'TND') === 0) {
                    $deskripsi = 'Tindakan';
                } elseif (strpos($kasir->kode_faktur, 'BBS') === 0) {
                    $deskripsi = 'Beli Bebas';
                } else {
                    $deskripsi = $kasir->jenis_perawatan ?? '-';
                }
            }

            $data[] = [
                'tanggal' => $kasir->tanggal,
                'kategori' => $kategori,
                'deskripsi' => $deskripsi,
                'jumlah' => $kasir->total ?? 0,
                'jenis_pembayaran' => $kasir->payment_method_1 ?? '-',
                'keterangan' => $kasir->keterangan ?? '-',
            ];
        }

        $filterValue = '-';
        if ($frekuensi === 'harian' && ! empty($tanggal)) {
            $filterValue = $tanggal;
        } elseif ($frekuensi === 'bulanan') {
            $bulanNama = [
                '01' => 'Januari', '02' => 'Februari', '03' => 'Maret',
                '04' => 'April', '05' => 'Mei', '06' => 'Juni',
                '07' => 'Juli', '08' => 'Agustus', '09' => 'September',
                '10' => 'Oktober', '11' => 'November', '12' => 'Desember',
            ];

            $bulanPadded = ! empty($bulan) ? str_pad($bulan, 2, '0', STR_PAD_LEFT) : '';
            $namaBulan = ! empty($bulanPadded) ? ($bulanNama[$bulanPadded] ?? $bulan) : '-';
            $tahunStr = ! empty($tahun) ? $tahun : '-';
            $filterValue = $namaBulan.' '.$tahunStr;
        }

        $filename = 'laporan_pemasukan_klinik_'.now()->format('Ymd_His').'.xlsx';

        return Excel::download(new PemasukanKlinikExport($data, $frekuensi, $filterValue), $filename);
    }

    public function pengeluaran(Request $request)
    {
        $frekuensi = $request->input('frekuensi', 'harian');
        $tanggal = $request->input('tanggal');
        $bulan = $request->input('bulan');
        $tahun = $request->input('tahun');
        $shouldLoad = $request->boolean('load');

        $data = [];
        $summary = [];

        if ($shouldLoad) {
            $query = Pembelian::query();

            if ($frekuensi === 'harian' && ! empty($tanggal)) {
                $query->where('tgl_pembelian', $tanggal);
            } elseif ($frekuensi === 'bulanan') {
                if (! empty($bulan) && ! empty($tahun)) {
                    $bulanPadded = str_pad($bulan, 2, '0', STR_PAD_LEFT);
                    $pattern = $tahun.'-'.$bulanPadded.'-%';
                    $query->where('tgl_pembelian', 'LIKE', $pattern);
                } elseif (! empty($tahun)) {
                    $query->where('tgl_pembelian', 'LIKE', $tahun.'-%');
                } elseif (! empty($bulan)) {
                    $bulanPadded = str_pad($bulan, 2, '0', STR_PAD_LEFT);
                    $query->where('tgl_pembelian', 'LIKE', '%-'.$bulanPadded.'-%');
                }
            }

            $allRecords = clone $query;
            $allPembelianRecords = $allRecords->get();

            foreach ($allPembelianRecords as $pembelian) {
                $kategori = $pembelian->jenis_pembelian ?? 'Lainnya';

                if (! isset($summary[$kategori])) {
                    $summary[$kategori] = 0;
                }
                $summary[$kategori] += (float) ($pembelian->total ?? 0);
            }

            $pembelianRecords = $query->paginate(10)->withQueryString();

            foreach ($pembelianRecords as $pembelian) {
                $data[] = [
                    'tanggal' => $pembelian->tgl_pembelian,
                    'nomor_faktur' => $pembelian->nomor_faktur ?? '-',
                    'kategori' => $pembelian->jenis_pembelian ?? 'Lainnya',
                    'supplier' => $pembelian->supplier ?? '-',
                    'jumlah' => (float) ($pembelian->total ?? 0),
                    'keterangan' => $pembelian->koreksi ?? '-',
                ];
            }
        }

        return Inertia::render('module/laporan/keuangan/pengeluaran/index', [
            'title' => 'Pengeluaran',
            'data' => $data,
            'summary' => $summary,
            'pagination' => $shouldLoad ? [
                'current_page' => $pembelianRecords->currentPage(),
                'last_page' => $pembelianRecords->lastPage(),
                'per_page' => $pembelianRecords->perPage(),
                'total' => $pembelianRecords->total(),
                'from' => $pembelianRecords->firstItem(),
                'to' => $pembelianRecords->lastItem(),
            ] : null,
            'filters' => [
                'frekuensi' => $frekuensi,
                'tanggal' => $tanggal,
                'bulan' => $bulan,
                'tahun' => $tahun,
            ],
        ]);
    }

    public function export_pengeluaran(Request $request)
    {
        $frekuensi = $request->input('frekuensi', 'harian');
        $tanggal = $request->input('tanggal');
        $bulan = $request->input('bulan');
        $tahun = $request->input('tahun');

        $query = Pembelian::query();

        if ($frekuensi === 'harian' && ! empty($tanggal)) {
            $query->where('tgl_pembelian', $tanggal);
        } elseif ($frekuensi === 'bulanan') {
            if (! empty($bulan) && ! empty($tahun)) {
                $bulanPadded = str_pad($bulan, 2, '0', STR_PAD_LEFT);
                $pattern = $tahun.'-'.$bulanPadded.'-%';
                $query->where('tgl_pembelian', 'LIKE', $pattern);
            } elseif (! empty($tahun)) {
                $query->where('tgl_pembelian', 'LIKE', $tahun.'-%');
            } elseif (! empty($bulan)) {
                $bulanPadded = str_pad($bulan, 2, '0', STR_PAD_LEFT);
                $query->where('tgl_pembelian', 'LIKE', '%-'.$bulanPadded.'-%');
            }
        }

        $pembelianRecords = $query->get();
        $data = [];

        foreach ($pembelianRecords as $pembelian) {
            $data[] = [
                'tanggal' => $pembelian->tgl_pembelian,
                'nomor_faktur' => $pembelian->nomor_faktur ?? '-',
                'kategori' => $pembelian->jenis_pembelian ?? 'Lainnya',
                'supplier' => $pembelian->supplier ?? '-',
                'jumlah' => (float) ($pembelian->total ?? 0),
                'keterangan' => $pembelian->koreksi ?? '-',
            ];
        }

        $filterValue = '-';
        if ($frekuensi === 'harian' && ! empty($tanggal)) {
            $filterValue = $tanggal;
        } elseif ($frekuensi === 'bulanan') {
            $bulanNama = [
                '01' => 'Januari', '02' => 'Februari', '03' => 'Maret',
                '04' => 'April', '05' => 'Mei', '06' => 'Juni',
                '07' => 'Juli', '08' => 'Agustus', '09' => 'September',
                '10' => 'Oktober', '11' => 'November', '12' => 'Desember',
            ];

            $bulanPadded = ! empty($bulan) ? str_pad($bulan, 2, '0', STR_PAD_LEFT) : '';
            $namaBulan = ! empty($bulanPadded) ? ($bulanNama[$bulanPadded] ?? $bulan) : '-';
            $tahunStr = ! empty($tahun) ? $tahun : '-';
            $filterValue = $namaBulan.' '.$tahunStr;
        }

        $filename = 'laporan_pengeluaran_klinik_'.now()->format('Ymd_His').'.xlsx';

        return Excel::download(new PengeluaranKlinikExport($data, $frekuensi, $filterValue), $filename);
    }

    public function keuangan_klinik(Request $request)
    {
        $year = $request->input('year', date('Y'));

        $hasFilter = $request->filled('year');

        if (! $hasFilter) {
            $data = [];
        } else {
            $months = [];
            for ($month = 1; $month <= 12; $month++) {
                $monthName = date('F', mktime(0, 0, 0, $month, 1));

                $pendapatan = Kasir::whereYear('tanggal', $year)
                    ->whereMonth('tanggal', $month)
                    ->sum(DB::raw('CAST(total as DECIMAL(15,2))'));

                $pengeluaran = Pembelian::whereYear('tgl_pembelian', $year)
                    ->whereMonth('tgl_pembelian', $month)
                    ->sum(DB::raw('CAST(total as DECIMAL(15,2))'));

                $months[] = [
                    'bulan' => $monthName,
                    'bulan_id' => $month,
                    'total_pendapatan' => $pendapatan ?: 0,
                    'total_pengeluaran' => $pengeluaran ?: 0,
                    'saldo' => ($pendapatan ?: 0) - ($pengeluaran ?: 0),
                ];
            }

            $data = $months;
        }

        return Inertia::render('module/laporan/keuangan/keuangan-klinik/index', [
            'title' => 'Keuangan Klinik',
            'data' => $data,
            'year' => $year,
        ]);
    }

    public function export_keuangan_klinik(Request $request)
    {
        $year = $request->input('year', date('Y'));
        
        // Optimasi: Ambil semua data pendapatan per bulan sekaligus
        $pendapatanData = Kasir::whereYear('tanggal', $year)
            ->select(DB::raw('MONTH(tanggal) as month'), DB::raw('SUM(CAST(total as DECIMAL(15,2))) as total'))
            ->groupBy('month')
            ->pluck('total', 'month');

        // Optimasi: Ambil semua data pengeluaran per bulan sekaligus
        $pengeluaranData = Pembelian::whereYear('tgl_pembelian', $year)
            ->select(DB::raw('MONTH(tgl_pembelian) as month'), DB::raw('SUM(CAST(total as DECIMAL(15,2))) as total'))
            ->groupBy('month')
            ->pluck('total', 'month');

        $months = [];
        for ($month = 1; $month <= 12; $month++) {
            $monthName = date('F', mktime(0, 0, 0, $month, 1));
            
            $pendapatan = $pendapatanData->get($month, 0);
            $pengeluaran = $pengeluaranData->get($month, 0);
            
            $months[] = [
                'bulan' => $monthName,
                'total_pendapatan' => (float)$pendapatan,
                'total_pengeluaran' => (float)$pengeluaran,
                'saldo_awal' => 0,
                'saldo_akhir' => 0,
            ];
        }

        $saldoAwal = 0;
        foreach ($months as $index => &$month) {
            $month['saldo_awal'] = $saldoAwal;
            $month['saldo_akhir'] = $saldoAwal + $month['total_pendapatan'] - $month['total_pengeluaran'];
            $saldoAwal = $month['saldo_akhir'];
        }

        $filename = 'laporan_keuangan_klinik_'.$year.'.xlsx';

        return Excel::download(new KeuanganKlinikExport($months, $year), $filename);
    }
}
