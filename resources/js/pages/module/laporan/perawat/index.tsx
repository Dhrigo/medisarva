import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader } from '@/components/ui/card';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, router, usePage } from '@inertiajs/react';
import { useState, useEffect } from 'react';
import { Search, Info, ChevronLeft, ChevronRight, X, FileDown, Eye } from 'lucide-react';

interface Pasien {
    no_rm: string;
    nama: string;
    seks: string;
}

interface Poli {
    nama: string;
}

interface Penjamin {
    nama: string;
}

interface AlergiKeterangan {
    nama?: string;
}

interface GcsEye {
    nama?: string;
}

interface GcsVerbal {
    nama?: string;
}

interface GcsMotorik {
    nama?: string;
}

interface GcsKesadaran {
    nama?: string;
}

interface KeluhanItem {
    keluhan?: string;
    durasi?: string;
}

interface TableData {
    keluhanList?: KeluhanItem[];
}

interface SoPerawat {
    tensi?: string;
    sistol?: string;
    distol?: string;
    suhu?: string;
    nadi?: string;
    rr?: string;
    spo2?: string;
    tinggi?: string;
    berat?: string;
    jenis_alergi?: string;
    alergi?: string;
    kesadaran?: string;
    eye?: string | number;
    verbal?: string | number;
    motorik?: string | number;
    summernote?: string;
    user_input?: string;
    tableData?: TableData;
    alergi_keterangan?: AlergiKeterangan;
    gcs_eye?: GcsEye;
    gcs_verbal?: GcsVerbal;
    gcs_motorik?: GcsMotorik;
    gcs_kesadaran?: GcsKesadaran;
}

interface PendaftaranItem {
    id: number;
    nomor_rm: string;
    nomor_register: string;
    tanggal_kujungan: string;
    pasien: Pasien;
    poli: Poli;
    penjamin: Penjamin;
    so_perawat?: SoPerawat;
}

interface PageProps {
    title: string;
    paginatedData: {
        data: PendaftaranItem[];
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
    };
    poliOptions: Array<{ id: number; nama: string }>;
    perawatOptions: Array<{ nama: string }>;
    filters?: {
        search?: string;
        date_start?: string;
        date_end?: string;
        filter_poli?: string;
        filter_perawat?: string;
        per_page?: number;
    };
    [key: string]: any;
}

const formatDate = (dateStr: string) => {
    if (!dateStr) return '-';
    try {
        const date = new Date(dateStr);
        return date.toLocaleDateString('id-ID', { day: '2-digit', month: '2-digit', year: 'numeric' });
    } catch {
        return dateStr;
    }
};

const formatTime = (dateStr: string) => {
    if (!dateStr) return '-';
    try {
        const date = new Date(dateStr);
        return date.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
    } catch {
        return '-';
    }
};

const formatGender = (seks: string) => {
    if (seks === '1' || seks?.toUpperCase() === 'L') return 'Laki-laki';
    if (seks === '2' || seks?.toUpperCase() === 'P') return 'Perempuan';
    return seks || '-';
};

const formatKeluhanList = (tableData?: TableData) => {
    if (!tableData || !tableData.keluhanList || tableData.keluhanList.length === 0) {
        return '-';
    }
    
    return tableData.keluhanList.map((item, index) => {
        const parts = [];
        if (item.keluhan) {
            parts.push(`Keluhan: ${item.keluhan}`);
        }
        if (item.durasi) {
            parts.push(`Durasi: ${item.durasi}`);
        }
        return parts.length > 0 ? parts.join('\n') : '-';
    }).join('\n\n');
};

const stripHtml = (input?: string) => {
    if (!input) return '-';
    let s = String(input);
    // Replace br tags with newlines
    s = s.replace(/<\s*br\s*\/?\s*>/gi, "\n");
    // Replace closing p, div, li tags with newlines
    s = s.replace(/<\s*\/\s*(p|div|li|h[1-6])\s*>/gi, "\n");
    // Replace opening p, div tags with newlines (but not at the start)
    s = s.replace(/<\s*(p|div|li|h[1-6])[^>]*>/gi, "\n");
    // Remove all other HTML tags
    s = s.replace(/<[^>]+>/g, '');
    // Decode HTML entities
    s = s.replace(/&nbsp;/g, ' ');
    s = s.replace(/&amp;/g, '&');
    s = s.replace(/&lt;/g, '<');
    s = s.replace(/&gt;/g, '>');
    s = s.replace(/&quot;/g, '"');
    s = s.replace(/&#39;/g, "'");
    s = s.replace(/\u00A0/g, ' ');
    // Clean up whitespace
    s = s.replace(/[\t ]+/g, ' ');
    s = s.replace(/\n{3,}/g, "\n\n");
    s = s.trim();
    return s || '-';
};

const formatKeluhan = (input?: string) => {
    if (!input) return '-';
    
    try {
        // Try to parse as JSON array
        const parsed = JSON.parse(input);
        
        if (Array.isArray(parsed) && parsed.length > 0) {
            // Format each item in the array
            return parsed.map((item, index) => {
                const parts = [];
                
                if (item.keluhan) {
                    parts.push(`Keluhan: ${item.keluhan}`);
                }
                if (item.keterangan) {
                    parts.push(`Keterangan: ${item.keterangan}`);
                }
                if (item.detail) {
                    parts.push(`Detail: ${item.detail}`);
                }
                
                return parts.length > 0 ? parts.join('\n') : '-';
            }).join('\n\n');
        }
    } catch (e) {
        // If not JSON, treat as regular text and strip HTML
        return stripHtml(input);
    }
    
    return stripHtml(input);
};

export default function LaporanPerawat() {
    const { title, paginatedData, poliOptions, perawatOptions, filters } = usePage<PageProps>().props;

    // State untuk filter
    const [tanggalAwal, setTanggalAwal] = useState(filters?.date_start || '');
    const [tanggalAkhir, setTanggalAkhir] = useState(filters?.date_end || '');
    const [search, setSearch] = useState(filters?.search || '');
    const [filterPoli, setFilterPoli] = useState(filters?.filter_poli || '');
    const [filterPerawat, setFilterPerawat] = useState(filters?.filter_perawat || '');
    const [perPage, setPerPage] = useState<number>(filters?.per_page || 50);
    const [isSearching, setIsSearching] = useState(false);

    // State untuk detail dialog
    const [showDetail, setShowDetail] = useState(false);
    const [detailRow, setDetailRow] = useState<PendaftaranItem | null>(null);

    const rows = paginatedData?.data || [];
    const currentPage = paginatedData?.current_page || 1;
    const lastPage = paginatedData?.last_page || 1;
    const total = paginatedData?.total || 0;

    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Laporan', href: '/laporan' },
        { title: 'Pelayanan Perawat', href: '/laporan/perawat' },
    ];

    // Debounced search
    useEffect(() => {
        if (!search && !tanggalAwal && !tanggalAkhir && !filterPoli && !filterPerawat) return;

        const timer = setTimeout(() => {
            handleTerapkan();
        }, 500);

        return () => clearTimeout(timer);
    }, [search]);

    const handleTerapkan = () => {
        setIsSearching(true);
        router.get(
            '/laporan/perawat',
            {
                load: 1,
                search: search,
                date_start: tanggalAwal,
                date_end: tanggalAkhir,
                filter_poli: filterPoli,
                filter_perawat: filterPerawat,
                per_page: perPage,
            },
            {
                preserveState: true,
                preserveScroll: true,
                onFinish: () => setIsSearching(false),
            }
        );
    };

    const handleReset = () => {
        setTanggalAwal('');
        setTanggalAkhir('');
        setSearch('');
        setFilterPoli('');
        setFilterPerawat('');
        setPerPage(50);
        
        router.get('/laporan/perawat', {}, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const gotoPage = (page: number) => {
        if (page < 1 || page > lastPage) return;

        router.get(
            '/laporan/perawat',
            {
                load: 1,
                search: search,
                date_start: tanggalAwal,
                date_end: tanggalAkhir,
                filter_poli: filterPoli,
                filter_perawat: filterPerawat,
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
        form.action = '/laporan/perawat/export';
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
            { name: 'poli', value: filterPoli },
            { name: 'perawat', value: filterPerawat },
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

    const openDetail = (row: PendaftaranItem) => {
        setDetailRow(row);
        setShowDetail(true);
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={title || 'Laporan Pelayanan Perawat'} />
            <div className="space-y-6 p-6">
                <Card>
                    <CardHeader>
                        <div className="space-y-4">
                            <div className="flex flex-wrap items-end gap-3">
                                {/* Filter Tanggal Awal */}
                                <div className="flex flex-col gap-2">
                                    <Label>Tanggal Awal</Label>
                                    <Input
                                        type="date"
                                        value={tanggalAwal}
                                        onChange={(e) => setTanggalAwal(e.target.value)}
                                        className="w-44 dark:[&::-webkit-calendar-picker-indicator]:invert"
                                    />
                                </div>

                                {/* Filter Tanggal Akhir */}
                                <div className="flex flex-col gap-2">
                                    <Label>Tanggal Akhir</Label>
                                    <Input
                                        type="date"
                                        value={tanggalAkhir}
                                        onChange={(e) => setTanggalAkhir(e.target.value)}
                                        className="w-44 dark:[&::-webkit-calendar-picker-indicator]:invert"
                                    />
                                </div>

                                {/* Filter Poli */}
                                <div className="flex flex-col gap-2">
                                    <Label>Poli</Label>
                                    <Select value={filterPoli || "all"} onValueChange={(v) => setFilterPoli(v === "all" ? "" : v)}>
                                        <SelectTrigger className="w-44">
                                            <SelectValue placeholder="Semua Poli" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="all">Semua Poli</SelectItem>
                                            {poliOptions?.map((poli) => (
                                                <SelectItem key={poli.id} value={String(poli.id)}>
                                                    {poli.nama}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </div>

                                {/* Filter Perawat */}
                                <div className="flex flex-col gap-2">
                                    <Label>Perawat</Label>
                                    <Select value={filterPerawat || "all"} onValueChange={(v) => setFilterPerawat(v === "all" ? "" : v)}>
                                        <SelectTrigger className="w-44">
                                            <SelectValue placeholder="Semua Perawat" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="all">Semua Perawat</SelectItem>
                                            {perawatOptions?.map((perawat, idx) => (
                                                <SelectItem key={idx} value={perawat.nama}>
                                                    {perawat.nama}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </div>

                                {/* Search */}
                                <div className="flex flex-col flex-1 min-w-[200px] gap-2">
                                    <Label>Cari</Label>
                                    <div className="relative">
                                        <Input
                                            type="text"
                                            placeholder="Cari pasien..."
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
                                        {isSearching && (
                                            <div className="absolute right-8 top-1/2 -translate-y-1/2">
                                                <div className="animate-pulse h-4 w-4 bg-blue-500 rounded-full" />
                                            </div>
                                        )}
                                    </div>
                                </div>

                                {/* Items per page */}
                                <div className="flex flex-col gap-2">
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

                                <Button onClick={handleReset} variant="outline">
                                    Reset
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

                    <CardContent>
                        {/* Table */}
                        <div className="overflow-x-auto border rounded-lg">
                            <table className="w-full text-sm border-collapse">
                                <thead className="bg-muted/50">
                                    <tr>
                                        <th className="p-2 text-center text-xs font-semibold border w-12">No</th>
                                        <th className="p-2 text-center text-xs font-semibold border w-32">No RM</th>
                                        <th className="p-2 text-left text-xs font-semibold border">Nama Pasien</th>
                                        <th className="p-2 text-center text-xs font-semibold border w-24">JK</th>
                                        <th className="p-2 text-center text-xs font-semibold border w-32">No Rawat</th>
                                        <th className="p-2 text-center text-xs font-semibold border w-32">Tanggal</th>
                                        <th className="p-2 text-left text-xs font-semibold border w-40">Poli</th>
                                        <th className="p-2 text-left text-xs font-semibold border w-40">Perawat</th>
                                        <th className="p-2 text-left text-xs font-semibold border w-32">Penjamin</th>
                                        <th className="p-2 text-center text-xs font-semibold border w-24">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {rows.length === 0 ? (
                                        <tr>
                                            <td colSpan={10} className="p-8 text-center text-muted-foreground border">
                                                {!tanggalAwal && !tanggalAkhir && !search && !filterPoli
                                                    ? 'Silakan terapkan filter untuk menampilkan data'
                                                    : 'Tidak ada data yang sesuai dengan filter'}
                                            </td>
                                        </tr>
                                    ) : (
                                        rows.map((row, idx) => (
                                            <tr key={row.id} className="border-b hover:bg-muted/20">
                                                <td className="p-2 text-center border">{(currentPage - 1) * perPage + idx + 1}</td>
                                                <td className="p-2 text-center border">
                                                    <Badge className="bg-blue-100 text-blue-800 border-blue-300 font-mono">
                                                        {row.nomor_rm || row.pasien?.no_rm || '-'}
                                                    </Badge>
                                                </td>
                                                <td className="p-2 border font-medium">{row.pasien?.nama || '-'}</td>
                                                <td className="p-2 text-center border">
                                                    {formatGender(row.pasien?.seks)}
                                                </td>
                                                <td className="p-2 text-center border font-mono text-xs">{row.nomor_register || '-'}</td>
                                                <td className="p-2 text-center border">
                                                    <div className="text-xs">
                                                        <div>{formatDate(row.tanggal_kujungan)}</div>
                                                        <div className="text-muted-foreground">{formatTime(row.tanggal_kujungan)}</div>
                                                    </div>
                                                </td>
                                                <td className="p-2 border">{row.poli?.nama || '-'}</td>
                                                <td className="p-2 border">{row.so_perawat?.user_input || '-'}</td>
                                                <td className="p-2 border">{row.penjamin?.nama || '-'}</td>
                                                <td className="p-2 text-center border">
                                                    <Button
                                                        size="sm"
                                                        variant="outline"
                                                        onClick={() => openDetail(row)}
                                                        className="h-7"
                                                    >
                                                        <Eye className="h-3 w-3 mr-1" />
                                                        Detail
                                                    </Button>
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

            {/* Detail Dialog */}
            <Dialog open={showDetail} onOpenChange={setShowDetail}>
                <DialogContent className="!max-w-6xl max-h-[90vh] overflow-hidden flex flex-col">
                    <DialogHeader className="px-6 pt-6 pb-2">
                        <DialogTitle>Detail Pemeriksaan Perawat</DialogTitle>
                    </DialogHeader>
                    {detailRow && (
                        <div className="space-y-4 px-6 pb-6 overflow-y-auto">
                            {/* Info Pasien */}
                            <div className="grid grid-cols-2 gap-4 p-4 bg-muted/30 rounded-lg">
                                <div>
                                    <p className="text-xs text-muted-foreground">No RM</p>
                                    <p className="font-semibold">{detailRow.nomor_rm || detailRow.pasien?.no_rm}</p>
                                </div>
                                <div>
                                    <p className="text-xs text-muted-foreground">Nama Pasien</p>
                                    <p className="font-semibold">{detailRow.pasien?.nama}</p>
                                </div>
                                <div>
                                    <p className="text-xs text-muted-foreground">No Rawat</p>
                                    <p className="font-mono text-sm">{detailRow.nomor_register}</p>
                                </div>
                                <div>
                                    <p className="text-xs text-muted-foreground">Tanggal</p>
                                    <p>{formatDate(detailRow.tanggal_kujungan)} {formatTime(detailRow.tanggal_kujungan)}</p>
                                </div>
                            </div>

                            {/* Vital Signs */}
                            <div>
                                <h4 className="font-semibold mb-2">Vital Signs</h4>
                                <div className="grid grid-cols-4 gap-3">
                                    <div className="p-3 border rounded">
                                        <p className="text-xs text-muted-foreground">Tensi</p>
                                        <p className="font-semibold">{detailRow.so_perawat?.tensi || '-'}</p>
                                    </div>
                                    <div className="p-3 border rounded">
                                        <p className="text-xs text-muted-foreground">Sistol</p>
                                        <p className="font-semibold">{detailRow.so_perawat?.sistol || '-'}</p>
                                    </div>
                                    <div className="p-3 border rounded">
                                        <p className="text-xs text-muted-foreground">Distol</p>
                                        <p className="font-semibold">{detailRow.so_perawat?.distol || '-'}</p>
                                    </div>
                                    <div className="p-3 border rounded">
                                        <p className="text-xs text-muted-foreground">Suhu</p>
                                        <p className="font-semibold">{detailRow.so_perawat?.suhu || '-'} °C</p>
                                    </div>
                                    <div className="p-3 border rounded">
                                        <p className="text-xs text-muted-foreground">Nadi</p>
                                        <p className="font-semibold">{detailRow.so_perawat?.nadi || '-'} x/mnt</p>
                                    </div>
                                    <div className="p-3 border rounded">
                                        <p className="text-xs text-muted-foreground">RR</p>
                                        <p className="font-semibold">{detailRow.so_perawat?.rr || '-'} x/mnt</p>
                                    </div>
                                    <div className="p-3 border rounded">
                                        <p className="text-xs text-muted-foreground">SpO2</p>
                                        <p className="font-semibold">{detailRow.so_perawat?.spo2 || '-'} %</p>
                                    </div>
                                    <div className="p-3 border rounded">
                                        <p className="text-xs text-muted-foreground">Tinggi</p>
                                        <p className="font-semibold">{detailRow.so_perawat?.tinggi || '-'} cm</p>
                                    </div>
                                    <div className="p-3 border rounded">
                                        <p className="text-xs text-muted-foreground">Berat</p>
                                        <p className="font-semibold">{detailRow.so_perawat?.berat || '-'} kg</p>
                                    </div>
                                </div>
                            </div>

                            {/* Alergi */}
                            <div>
                                <h4 className="font-semibold mb-2">Alergi</h4>
                                <div className="grid grid-cols-2 gap-3">
                                    <div className="p-3 border rounded">
                                        <p className="text-xs text-muted-foreground">Jenis Alergi</p>
                                        <p className="font-semibold">
                                            {detailRow.so_perawat?.jenis_alergi === '00' ? 'Tidak Ada' : detailRow.so_perawat?.jenis_alergi || '-'}
                                        </p>
                                    </div>
                                    <div className="p-3 border rounded">
                                        <p className="text-xs text-muted-foreground">Alergi</p>
                                        <p className="font-semibold">
                                            {detailRow.so_perawat?.alergi_keterangan?.nama || 
                                             (detailRow.so_perawat?.alergi === '00' ? 'Tidak Ada' : detailRow.so_perawat?.alergi) || '-'}
                                        </p>
                                    </div>
                                </div>
                            </div>

                            {/* GCS & Kesadaran */}
                            <div>
                                <h4 className="font-semibold mb-2">Kesadaran & GCS</h4>
                                <div className="grid grid-cols-4 gap-3">
                                    <div className="p-3 border rounded">
                                        <p className="text-xs text-muted-foreground">Kesadaran</p>
                                        <p className="font-semibold">
                                            {detailRow.so_perawat?.gcs_kesadaran?.nama || 
                                             detailRow.so_perawat?.kesadaran || '-'}
                                        </p>
                                    </div>
                                    <div className="p-3 border rounded">
                                        <p className="text-xs text-muted-foreground">GCS Eye</p>
                                        <p className="font-semibold">
                                            {detailRow.so_perawat?.gcs_eye?.nama || 
                                             detailRow.so_perawat?.eye || '-'}
                                        </p>
                                    </div>
                                    <div className="p-3 border rounded">
                                        <p className="text-xs text-muted-foreground">GCS Verbal</p>
                                        <p className="font-semibold">
                                            {detailRow.so_perawat?.gcs_verbal?.nama || 
                                             detailRow.so_perawat?.verbal || '-'}
                                        </p>
                                    </div>
                                    <div className="p-3 border rounded">
                                        <p className="text-xs text-muted-foreground">GCS Motorik</p>
                                        <p className="font-semibold">
                                            {detailRow.so_perawat?.gcs_motorik?.nama || 
                                             detailRow.so_perawat?.motorik || '-'}
                                        </p>
                                    </div>
                                </div>
                            </div>

                            {/* Keluhan */}
                            <div>
                                <h4 className="font-semibold mb-2">Keluhan</h4>
                                <div className="p-3 border rounded">
                                    <p className="whitespace-pre-wrap">{formatKeluhanList(detailRow.so_perawat?.tableData)}</p>
                                </div>
                            </div>
                        </div>
                    )}
                </DialogContent>
            </Dialog>
        </AppLayout>
    );
}
