import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, router, usePage } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import { Search, FileDown, ChevronLeft, ChevronRight, BarChart3, Info, X } from 'lucide-react';

interface ICD10Item {
    kode_icd10: string;
    nama_icd10: string;
    jumlah_kunjungan: number;
    jumlah_pasien: number;
}

interface PageProps {
    title: string;
    paginatedData: {
        data: ICD10Item[];
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
    };
    filters: {
        search: string;
        date_start: string;
        date_end: string;
        per_page: number;
    };
}

const formatNumber = (num: number) => {
    return new Intl.NumberFormat('id-ID').format(num);
};

export default function LaporanTopICD10() {
    const { title, paginatedData, filters } = usePage().props as unknown as PageProps;
    
    // State untuk filter
    const [tanggalAwal, setTanggalAwal] = useState(filters?.date_start || '');
    const [tanggalAkhir, setTanggalAkhir] = useState(filters?.date_end || '');
    const [search, setSearch] = useState(filters?.search || '');
    const [perPage, setPerPage] = useState<number>(filters?.per_page || 100);

    const rows = paginatedData?.data || [];
    const currentPage = paginatedData?.current_page || 1;
    const lastPage = paginatedData?.last_page || 1;
    const total = paginatedData?.total || 0;

    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Laporan', href: '/laporan' },
        { title: 'Top 10 ICD-10', href: '/laporan/top-icd10' },
    ];

    const hasFiltered = tanggalAwal || tanggalAkhir || search;

    // Hitung max value untuk bar chart (untuk kunjungan dan pasien)
    const maxKunjungan = useMemo(() => {
        if (rows.length === 0) return 1;
        return Math.max(...rows.map(r => r.jumlah_kunjungan || 0));
    }, [rows]);
    
    const maxPasien = useMemo(() => {
        if (rows.length === 0) return 1;
        return Math.max(...rows.map(r => r.jumlah_pasien || 0));
    }, [rows]);

    const handleTerapkan = () => {
        router.get(
            '/laporan/top-icd10',
            {
                load: 1,
                date_start: tanggalAwal,
                date_end: tanggalAkhir,
                search: search,
                per_page: perPage,
            },
            {
                preserveState: true,
                preserveScroll: true,
            }
        );
    };

    const gotoPage = (page: number) => {
        if (page < 1 || page > lastPage) return;
        
        router.get(
            '/laporan/top-icd10',
            {
                load: 1,
                date_start: tanggalAwal,
                date_end: tanggalAkhir,
                search: search,
                per_page: perPage,
                page: page,
            },
            {
                preserveState: true,
                preserveScroll: false,
                onSuccess: () => {
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                },
            }
        );
    };

    const handleExport = () => {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '/laporan/top-icd10/export';
        form.target = '_blank';

        const csrf = document.querySelector('meta[name="csrf-token"]');
        if (csrf) {
            const csrfInput = document.createElement('input');
            csrfInput.type = 'hidden';
            csrfInput.name = '_token';
            csrfInput.value = csrf.getAttribute('content') || '';
            form.appendChild(csrfInput);
        }

        const fields = [
            { name: 'tanggal_awal', value: tanggalAwal },
            { name: 'tanggal_akhir', value: tanggalAkhir },
            { name: 'search', value: search },
        ];

        fields.forEach(field => {
            if (field.value) {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = field.name;
                input.value = field.value;
                form.appendChild(input);
            }
        });

        document.body.appendChild(form);
        form.submit();
        document.body.removeChild(form);
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={title || 'Laporan Top 10 ICD-10'} />
            <div className="space-y-6 p-6">
                <Card>
                    <CardHeader>
                        <div className="space-y-4">
                            <div className="flex flex-wrap items-end gap-3">
                                {/* Filter Tanggal Awal */}
                                <div className="flex flex-col">
                                    <Label>Tanggal Awal</Label>
                                    <Input
                                        type="date"
                                        value={tanggalAwal}
                                        onChange={(e) => setTanggalAwal(e.target.value)}
                                        className="w-44"
                                    />
                                </div>

                                {/* Filter Tanggal Akhir */}
                                <div className="flex flex-col">
                                    <Label>Tanggal Akhir</Label>
                                    <Input
                                        type="date"
                                        value={tanggalAkhir}
                                        onChange={(e) => setTanggalAkhir(e.target.value)}
                                        className="w-44"
                                    />
                                </div>

                                {/* Search */}
                                <div className="flex flex-col flex-1 min-w-[200px]">
                                    <Label>Cari ICD-10 (Kode: J00, Nama: Diare)</Label>
                                    <div className="relative">
                                        <Input
                                            type="text"
                                            placeholder="Ketik kode (J00) atau nama diagnosa..."
                                            value={search}
                                            onChange={(e) => setSearch(e.target.value)}
                                            className="pr-8"
                                        />
                                        {search && (
                                            <button
                                                onClick={() => setSearch('')}
                                                className="absolute right-2 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600"
                                            >
                                                <X className="h-4 w-4" />
                                            </button>
                                        )}
                                    </div>
                                </div>

                                {/* Items per page */}
                                <div className="flex flex-col">
                                    <Label>Per Halaman</Label>
                                    <Select value={String(perPage)} onValueChange={(v) => setPerPage(Number(v))}>
                                        <SelectTrigger className="w-24">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="10">10</SelectItem>
                                            <SelectItem value="25">25</SelectItem>
                                            <SelectItem value="50">50</SelectItem>
                                            <SelectItem value="100">100</SelectItem>
                                        </SelectContent>
                                    </Select>
                                </div>

                                {/* Buttons */}
                                <Button onClick={handleTerapkan} className="bg-green-600 hover:bg-green-700">
                                    <Search className="h-4 w-4 mr-2" />
                                    Terapkan
                                </Button>

                                {rows.length > 0 && (
                                    <Button onClick={handleExport} variant="outline" className="border-green-600 text-green-600 hover:bg-green-50">
                                        <FileDown className="h-4 w-4 mr-2" />
                                        Export Excel
                                    </Button>
                                )}
                            </div>
                        </div>
                    </CardHeader>
                </Card>

                {/* Card Diagram Bar Chart Vertikal - Seperti Top 10 Obat Keluar */}
                {rows.length > 0 && (
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <BarChart3 className="h-5 w-5 text-blue-600" />
                                Grafik Top 10 ICD-10
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            <div className="space-y-6">
                                {/* Chart Container */}
                                <div className="relative h-80 flex items-end justify-between gap-2 border-b border-l border-gray-300 pb-2 pl-2">
                                    {/* Y-axis labels */}
                                    <div className="absolute left-0 top-0 bottom-0 flex flex-col justify-between text-xs text-gray-600 pr-2 -ml-12">
                                        <span>{formatNumber(maxKunjungan)}</span>
                                        <span>{formatNumber(Math.floor(maxKunjungan * 0.75))}</span>
                                        <span>{formatNumber(Math.floor(maxKunjungan * 0.5))}</span>
                                        <span>{formatNumber(Math.floor(maxKunjungan * 0.25))}</span>
                                        <span>0</span>
                                    </div>
                                    
                                    {/* Bars */}
                                    {rows.slice(0, 10).map((row, idx) => {
                                        const heightPercentage = maxKunjungan > 0 ? (row.jumlah_kunjungan / maxKunjungan) * 100 : 0;
                                        const colors = [
                                            '#3b82f6',  // blue-500
                                            '#a855f7',  // purple-500
                                            '#ec4899',  // pink-500
                                            '#f97316',  // orange-500
                                            '#14b8a6',  // teal-500
                                            '#06b6d4',  // cyan-500
                                            '#6366f1',  // indigo-500
                                            '#f59e0b',  // amber-500
                                            '#10b981',  // emerald-500
                                            '#8b5cf6'   // violet-500
                                        ];
                                        
                                        return (
                                            <div key={idx} className="flex-1 flex flex-col items-center gap-2 group">
                                                {/* Bar */}
                                                <div className="relative w-full flex flex-col items-center justify-end h-full">
                                                    <div 
                                                        className="w-full rounded-t transition-all duration-500 hover:opacity-80 cursor-pointer relative"
                                                        style={{ 
                                                            height: `${heightPercentage}%`,
                                                            backgroundColor: colors[idx]
                                                        }}
                                                        title={`${row.kode_icd10} - ${row.nama_icd10}\nKunjungan: ${formatNumber(row.jumlah_kunjungan)}\nPasien: ${formatNumber(row.jumlah_pasien)}`}
                                                    >
                                                        {/* Value on top of bar */}
                                                        <div className="absolute -top-6 left-1/2 -translate-x-1/2 text-xs font-semibold text-gray-700 whitespace-nowrap">
                                                            {formatNumber(row.jumlah_kunjungan)}
                                                        </div>
                                                    </div>
                                                </div>
                                                
                                                {/* Label */}
                                                <div className="text-xs text-center w-full">
                                                    <div className="font-mono font-semibold text-gray-700 truncate" title={row.kode_icd10}>
                                                        {row.kode_icd10}
                                                    </div>
                                                </div>
                                            </div>
                                        );
                                    })}
                                </div>
                                
                                {/* Legend */}
                                <div className="text-center">
                                    <p className="text-sm font-semibold text-gray-700">Jumlah Kunjungan</p>
                                </div>
                                
                                {/* Detail List */}
                                <div className="grid grid-cols-1 md:grid-cols-2 gap-2 pt-4 border-t">
                                    {rows.slice(0, 10).map((row, idx) => (
                                        <div key={idx} className="flex items-center gap-2 text-xs">
                                            <span className="font-semibold text-gray-600 w-6">{idx + 1}.</span>
                                            <Badge className="bg-blue-100 text-blue-800 border-blue-300 font-mono">
                                                {row.kode_icd10}
                                            </Badge>
                                            <span className="text-gray-700 truncate flex-1" title={row.nama_icd10}>
                                                {row.nama_icd10}
                                            </span>
                                            <div className="flex gap-2 text-xs">
                                                <span className="text-green-700 font-semibold whitespace-nowrap">
                                                    {formatNumber(row.jumlah_kunjungan)} K
                                                </span>
                                                <span className="text-purple-700 font-semibold whitespace-nowrap">
                                                    {formatNumber(row.jumlah_pasien)} P
                                                </span>
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            </div>
                        </CardContent>
                    </Card>
                )}

                {/* Card Tabel */}
                <Card>
                    <CardContent className="pt-6">
                        {/* Table */}
                        <div className="overflow-x-auto border rounded-lg">
                            <table className="w-full text-sm border-collapse">
                                <thead className="bg-muted/50">
                                    <tr>
                                        <th className="p-2 text-center text-xs font-semibold border w-16">No</th>
                                        <th className="p-2 text-center text-xs font-semibold border w-32">Kode ICD-10</th>
                                        <th className="p-2 text-left text-xs font-semibold border">Nama Diagnosa</th>
                                        <th className="p-2 text-center text-xs font-semibold border w-40">Jumlah Kunjungan</th>
                                        <th className="p-2 text-center text-xs font-semibold border w-40">Jumlah Pasien</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {rows.length === 0 ? (
                                        <tr>
                                            <td colSpan={5} className="p-8 text-center text-muted-foreground border">
                                                {!hasFiltered 
                                                    ? 'Silakan terapkan filter untuk menampilkan data' 
                                                    : 'Tidak ada data yang sesuai dengan filter'}
                                            </td>
                                        </tr>
                                    ) : (
                                        rows.map((row, idx) => (
                                            <tr key={idx} className="border-b hover:bg-muted/20">
                                                <td className="p-2 text-center border">{(currentPage - 1) * perPage + idx + 1}</td>
                                                <td className="p-2 text-center border">
                                                    <Badge className="bg-blue-100 text-blue-800 border-blue-300 font-mono">
                                                        {row.kode_icd10 || '-'}
                                                    </Badge>
                                                </td>
                                                <td className="p-2 text-left border font-medium">{row.nama_icd10 || '-'}</td>
                                                <td className="p-2 text-center border">
                                                    <span className="font-semibold text-green-700">
                                                        {formatNumber(row.jumlah_kunjungan || 0)}
                                                    </span>
                                                </td>
                                                <td className="p-2 text-center border">
                                                    <span className="font-semibold text-purple-700">
                                                        {formatNumber(row.jumlah_pasien || 0)}
                                                    </span>
                                                </td>
                                            </tr>
                                        ))
                                    )}
                                </tbody>
                            </table>
                        </div>

                        {/* Pagination */}
                        {rows.length > 0 && (
                            <div className="mt-4 flex items-center justify-between border-t pt-4">
                                <div className="text-sm text-muted-foreground">
                                    Menampilkan {(currentPage - 1) * perPage + 1} - {Math.min(currentPage * perPage, total)} dari {total} data
                                </div>
                                <div className="flex items-center gap-2">
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        onClick={() => gotoPage(currentPage - 1)}
                                        disabled={currentPage === 1}
                                    >
                                        <ChevronLeft className="h-4 w-4 mr-1" />
                                        Sebelumnya
                                    </Button>
                                    <span className="text-sm">
                                        Halaman {currentPage} dari {lastPage}
                                    </span>
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        onClick={() => gotoPage(currentPage + 1)}
                                        disabled={currentPage === lastPage}
                                    >
                                        Selanjutnya
                                        <ChevronRight className="h-4 w-4 ml-1" />
                                    </Button>
                                </div>
                            </div>
                        )}
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}
