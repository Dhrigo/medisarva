import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, router, usePage } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import { Search, Info, ChevronLeft, ChevronRight, X } from 'lucide-react';

interface Pasien {
    no_rm: string;
    nik: string;
    nama: string;
    seks: string;
}

interface AntrianItem {
    id: number;
    pasien_id: number;
    prefix: string;
    nomor: number;
    tanggal: string;
    created_at: string;
    updated_at: string;
    pasien: Pasien | null;
    // Properti computed untuk kompatibilitas dengan kode yang ada
    nomor_antrian: string;
}

interface PageProps {
    title: string;
    antrianData: {
        data: AntrianItem[];
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
    };
    filters?: {
        tanggal_awal?: string;
        tanggal_akhir?: string;
        search?: string;
        per_page?: number;
    };
}

const formatSeks = (value?: string) => {
    const v = String(value ?? '').trim();
    if (v === '1' || v.toUpperCase() === 'L') return 'Laki-laki';
    if (v === '2' || v.toUpperCase() === 'P') return 'Perempuan';
    return '-';
};

const formatDate = (dateString?: string) => {
    if (!dateString) return '-';
    
    try {
        // Coba parsing sebagai ISO date string (untuk created_at)
        const date = new Date(dateString);
        if (!isNaN(date.getTime())) {
            return date.toLocaleDateString('id-ID', { year: 'numeric', month: '2-digit', day: '2-digit' });
        }
    } catch {}
    
    // Jika format YYYY-MM-DD (untuk tanggal)
    if (dateString.match(/^\d{4}-\d{2}-\d{2}$/)) {
        const [year, month, day] = dateString.split('-');
        return `${day}/${month}/${year}`;
    }
    
    return '-';
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Laporan', href: '' },
    { title: 'Antrian', href: '' },
];

export default function LaporanAntrian() {
    const { title, antrianData, filters } = usePage().props as unknown as PageProps;
    
    // State untuk filter
    const [tanggalAwal, setTanggalAwal] = useState(filters?.tanggal_awal || '');
    const [tanggalAkhir, setTanggalAkhir] = useState(filters?.tanggal_akhir || '');
    const [search, setSearch] = useState(filters?.search || '');
    const [perPage, setPerPage] = useState<number>(filters?.per_page || 50);

    // Pagination data dari server
    const currentPage = antrianData?.current_page || 1;
    const lastPage = antrianData?.last_page || 1;
    const total = antrianData?.total || 0;
    const rows = useMemo(() => {
    return (antrianData?.data || []).map(item => ({
        ...item,
        // Membuat properti computed nomor_antrian dari prefix dan nomor
        nomor_antrian: `${item.prefix}${item.nomor}`
    }));
}, [antrianData]);

    // Check apakah data sudah di-load (ada filter yang diterapkan)
    const hasFiltered = filters?.tanggal_awal || filters?.tanggal_akhir || filters?.search;

    // Handler untuk apply filter (load data)
    const applyFilters = () => {
        const params: Record<string, string | number> = {
            load: 1, // Flag untuk load data
            per_page: perPage,
            page: 1,
        };
        if (tanggalAwal) params.tanggal_awal = tanggalAwal;
        if (tanggalAkhir) params.tanggal_akhir = tanggalAkhir;
        if (search) params.search = search;

        router.get(route('laporan.antrian'), params, {
            preserveState: true,
            preserveScroll: true,
            only: ['antrianData', 'filters'],
        });
    };

    // Handler untuk reset filter
    const handleReset = () => {
        setTanggalAwal('');
        setTanggalAkhir('');
        setSearch('');
        
        // Reload tanpa data
        router.get(route('laporan.antrian'), {}, {
            preserveState: false,
            preserveScroll: true,
        });
    };

    // Handler untuk pagination
    const gotoPage = (page: number) => {
        const params: Record<string, string | number> = {
            load: 1,
            page,
            per_page: perPage,
        };
        if (tanggalAwal) params.tanggal_awal = tanggalAwal;
        if (tanggalAkhir) params.tanggal_akhir = tanggalAkhir;
        if (search) params.search = search;

        router.get(route('laporan.antrian'), params, {
            preserveState: true,
            preserveScroll: false,
        });
    };

    // Handler untuk export
    const handleExport = () => {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = route('laporan.antrian.export');
        
        const csrf = document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement | null;
        if (csrf?.content) {
            const csrfInput = document.createElement('input');
            csrfInput.type = 'hidden';
            csrfInput.name = '_token';
            csrfInput.value = csrf.content;
            form.appendChild(csrfInput);
        }

        // Kirim filter untuk export semua data yang sesuai filter
        if (tanggalAwal) {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'tanggal_awal';
            input.value = tanggalAwal;
            form.appendChild(input);
        }
        if (tanggalAkhir) {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'tanggal_akhir';
            input.value = tanggalAkhir;
            form.appendChild(input);
        }
        if (search) {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'search';
            input.value = search;
            form.appendChild(input);
        }

        document.body.appendChild(form);
        form.submit();
        document.body.removeChild(form);
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={title || 'Laporan Antrian'} />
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

                                {/* Search */}
                                <div className="flex flex-col flex-1 min-w-[200px] gap-2">
                                    <Label>Cari (No RM, NIK, Nama, No Antrian)</Label>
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
                                    </div>
                                </div>

                                {/* Per Page */}
                                <div className="flex flex-col gap-2">
                                    <Label>Tampilkan</Label>
                                    <Select value={String(perPage)} onValueChange={(v) => setPerPage(Number(v))}>
                                        <SelectTrigger className="w-28">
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

                                <div className="ms-auto" />

                                {/* Button Terapkan (Hijau dengan icon Search) */}
                                <Button onClick={applyFilters} className="bg-green-600 hover:bg-green-700 text-white">
                                    <Search className="mr-2 h-4 w-4" /> Terapkan
                                </Button>

                                {/* Button Reset */}
                                <Button onClick={handleReset} variant="outline">
                                    Reset
                                </Button>

                                {/* Button Export */}
                                <Button onClick={handleExport} variant="outline" disabled={rows.length === 0}>
                                    Export Excel
                                </Button>
                            </div>
                        </div>
                    </CardHeader>

                    <CardContent>

                        <div className="overflow-x-auto">
                            <table className="w-full border-collapse border">
                                <thead>
                                    <tr className="border-b bg-muted/40">
                                        <th className="p-2 text-center text-sm font-semibold border">No</th>
                                        <th className="p-2 text-center text-sm font-semibold border">No RM</th>
                                        <th className="p-2 text-center text-sm font-semibold border">NIK</th>
                                        <th className="p-2 text-left text-sm font-semibold border">Nama Pasien</th>
                                        <th className="p-2 text-center text-sm font-semibold border">Jenis Kelamin</th>
                                        <th className="p-2 text-center text-sm font-semibold border">Nomor Antrian</th>
                                        <th className="p-2 text-center text-sm font-semibold border">Tanggal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {rows.length === 0 ? (
                                        <tr>
                                            <td colSpan={7} className="p-8 text-center text-muted-foreground border">
                                                {!hasFiltered 
                                                    ? 'Silakan terapkan filter untuk menampilkan data' 
                                                    : 'Tidak ada data yang sesuai dengan filter'}
                                            </td>
                                        </tr>
                                    ) : (
                                        rows.map((row, idx) => (
                                            <tr key={row.id} className="border-b hover:bg-muted/20">
                                                <td className="p-2 text-center text-sm border">
                                                    {(currentPage - 1) * perPage + idx + 1}
                                                </td>
                                                <td className="p-2 text-center text-sm border font-mono">
                                                    {row.pasien?.no_rm || '-'}
                                                </td>
                                                <td className="p-2 text-center text-sm border">
                                                    {row.pasien?.nik || '-'}
                                                </td>
                                                <td className="p-2 text-left text-sm border">
                                                    {row.pasien?.nama || '-'}
                                                </td>
                                                <td className="p-2 text-center text-sm border">
                                                    {formatSeks(row.pasien?.seks)}
                                                </td>
                                                <td className="p-2 text-center text-sm border">
                                                    <Badge className="bg-blue-100 text-blue-800 border-blue-300">
                                                        {row.nomor_antrian || '-'}
                                                    </Badge>
                                                </td>
                                                <td className="p-2 text-center text-sm border">
                                                    {formatDate(row.tanggal || row.created_at)}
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
