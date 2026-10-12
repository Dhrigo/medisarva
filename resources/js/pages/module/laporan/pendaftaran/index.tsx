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
    nama: string;
    seks: string;
}

interface Poli {
    nama: string;
}

interface Dokter {
    nama?: string;
    namauser?: {
        name: string;
    };
}

interface Penjamin {
    nama: string;
}

interface SoPerawat {
    created_at?: string;
}

interface SoapDokter {
    created_at?: string;
}

interface PelayananStatus {
    waktu_panggil_dokter?: string;
}

interface Apotek {
    created_at?: string;
}

interface PendaftaranItem {
    id: number;
    nomor_register: string;
    tanggal_kujungan: string;
    antrian: string;
    pasien: Pasien;
    poli: Poli;
    dokter: Dokter;
    penjamin: Penjamin;
    so_perawat?: SoPerawat;
    soap_dokter?: SoapDokter;
    pelayanan_statuses?: PelayananStatus;
    apoteks?: Apotek[];
}

interface PageProps {
    title: string;
    pendaftaranData: {
        data: PendaftaranItem[];
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
    };
    poliOptions: Array<{ id: number; nama: string }>;
    dokterOptions: Array<{ id: number; nama: string }>;
    filters?: {
        tanggal_awal?: string;
        tanggal_akhir?: string;
        search?: string;
        filter_poli?: string;
        filter_dokter?: string;
        per_page?: number;
    };
}

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Laporan', href: '' },
    { title: 'Pendaftaran', href: '' },
];

const formatDateTime = (dateString?: string) => {
    if (!dateString) return { date: '-', time: '-' };
    try {
        const date = new Date(dateString);
        const dateStr = date.toLocaleDateString('id-ID', { year: 'numeric', month: '2-digit', day: '2-digit' });
        const timeStr = date.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
        return { date: dateStr, time: timeStr };
    } catch {
        return { date: '-', time: '-' };
    }
};

export default function LaporanPendaftaran() {
    const { title, pendaftaranData, poliOptions, dokterOptions, filters } = usePage().props as unknown as PageProps;
    
    // State untuk filter
    const [tanggalAwal, setTanggalAwal] = useState(filters?.tanggal_awal || '');
    const [tanggalAkhir, setTanggalAkhir] = useState(filters?.tanggal_akhir || '');
    const [search, setSearch] = useState(filters?.search || '');
    const [filterPoli, setFilterPoli] = useState(filters?.filter_poli || '');
    const [filterDokter, setFilterDokter] = useState(filters?.filter_dokter || '');
    const [perPage, setPerPage] = useState<number>(filters?.per_page || 50);

    // Pagination data dari server
    const currentPage = pendaftaranData?.current_page || 1;
    const lastPage = pendaftaranData?.last_page || 1;
    const total = pendaftaranData?.total || 0;
    const rows = useMemo(() => (pendaftaranData?.data || []) as PendaftaranItem[], [pendaftaranData]);

    // Check apakah data sudah di-load
    const hasFiltered = filters?.tanggal_awal || filters?.tanggal_akhir || filters?.search || filters?.filter_poli || filters?.filter_dokter;

    // Handler untuk apply filter
    const applyFilters = () => {
        const params: Record<string, string | number> = {
            load: 1,
            per_page: perPage,
            page: 1,
        };
        if (tanggalAwal) params.tanggal_awal = tanggalAwal;
        if (tanggalAkhir) params.tanggal_akhir = tanggalAkhir;
        if (search) params.search = search;
        if (filterPoli) params.filter_poli = filterPoli;
        if (filterDokter) params.filter_dokter = filterDokter;

        router.get(route('laporan.pendaftaran'), params, {
            preserveState: true,
            preserveScroll: true,
            only: ['pendaftaranData', 'filters'],
        });
    };

    // Handler untuk reset filter
    const handleReset = () => {
        setTanggalAwal('');
        setTanggalAkhir('');
        setSearch('');
        setFilterPoli('');
        setFilterDokter('');
        
        router.get(route('laporan.pendaftaran'), {}, {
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
        if (filterPoli) params.filter_poli = filterPoli;
        if (filterDokter) params.filter_dokter = filterDokter;

        router.get(route('laporan.pendaftaran'), params, {
            preserveState: true,
            preserveScroll: false,
        });
    };

    // Handler untuk export
    const handleExport = () => {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = route('laporan.pendaftaran.export');
        
        const csrf = document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement | null;
        if (csrf?.content) {
            const csrfInput = document.createElement('input');
            csrfInput.type = 'hidden';
            csrfInput.name = '_token';
            csrfInput.value = csrf.content;
            form.appendChild(csrfInput);
        }

        // Kirim filter untuk export semua data yang sesuai filter
        const fields = [
            { name: 'tanggal_awal', value: tanggalAwal },
            { name: 'tanggal_akhir', value: tanggalAkhir },
            { name: 'search', value: search },
            { name: 'filter_poli', value: filterPoli },
            { name: 'filter_dokter', value: filterDokter },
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
            <Head title={title || 'Laporan Pendaftaran'} />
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
                                    <Select value={filterPoli || '__all__'} onValueChange={(v) => setFilterPoli(v === '__all__' ? '' : v)}>
                                        <SelectTrigger className="w-48">
                                            <SelectValue placeholder="Semua Poli" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="__all__">Semua Poli</SelectItem>
                                            {poliOptions.map((poli) => (
                                                <SelectItem key={poli.id} value={String(poli.id)}>
                                                    {poli.nama}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </div>

                                {/* Filter Dokter */}
                                <div className="flex flex-col gap-2">
                                    <Label>Dokter</Label>
                                    <Select value={filterDokter || '__all__'} onValueChange={(v) => setFilterDokter(v === '__all__' ? '' : v)}>
                                        <SelectTrigger className="w-48">
                                            <SelectValue placeholder="Semua Dokter" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="__all__">Semua Dokter</SelectItem>
                                            {dokterOptions.map((dokter) => (
                                                <SelectItem key={dokter.id} value={String(dokter.id)}>
                                                    {dokter.nama}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </div>

                                {/* Search */}
                                <div className="flex flex-col flex-1 min-w-[200px] gap-2">
                                    <Label>Cari (No RM, No Rawat, Nama)</Label>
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
                            <table className="w-full border-collapse border text-sm">
                                <thead>
                                    <tr className="border-b bg-muted/40">
                                        <th className="p-2 text-center text-xs font-semibold border" rowSpan={2}>No</th>
                                        <th className="p-2 text-center text-xs font-semibold border" rowSpan={2}>No RM</th>
                                        <th className="p-2 text-left text-xs font-semibold border" rowSpan={2}>Nama</th>
                                        <th className="p-2 text-center text-xs font-semibold border" rowSpan={2}>No Rawat</th>
                                        <th className="p-2 text-center text-xs font-semibold border" rowSpan={2}>Jenis Kelamin</th>
                                        <th className="p-2 text-center text-xs font-semibold border" rowSpan={2}>Tgl Kunjungan</th>
                                        <th className="p-2 text-center text-xs font-semibold border" rowSpan={2}>Jam</th>
                                        <th className="p-2 text-left text-xs font-semibold border" rowSpan={2}>Poli</th>
                                        <th className="p-2 text-left text-xs font-semibold border" rowSpan={2}>Dokter</th>
                                        <th className="p-2 text-left text-xs font-semibold border" rowSpan={2}>Penjamin</th>
                                        <th className="p-2 text-center text-xs font-semibold border" rowSpan={2}>Antrian</th>
                                        <th className="p-2 text-center text-xs font-semibold border" colSpan={2}>Perawat</th>
                                        <th className="p-2 text-center text-xs font-semibold border" colSpan={2}>Panggil Dokter</th>
                                        <th className="p-2 text-center text-xs font-semibold border" colSpan={2}>Dokter</th>
                                        <th className="p-2 text-center text-xs font-semibold border" colSpan={2}>Apotek</th>
                                    </tr>
                                    <tr className="border-b bg-muted/40">
                                        <th className="p-1 text-center text-xs font-semibold border">Tgl</th>
                                        <th className="p-1 text-center text-xs font-semibold border">Jam</th>
                                        <th className="p-1 text-center text-xs font-semibold border">Tgl</th>
                                        <th className="p-1 text-center text-xs font-semibold border">Jam</th>
                                        <th className="p-1 text-center text-xs font-semibold border">Tgl</th>
                                        <th className="p-1 text-center text-xs font-semibold border">Jam</th>
                                        <th className="p-1 text-center text-xs font-semibold border">Tgl</th>
                                        <th className="p-1 text-center text-xs font-semibold border">Jam</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {rows.length === 0 ? (
                                        <tr>
                                            <td colSpan={19} className="p-8 text-center text-muted-foreground border">
                                                {!hasFiltered 
                                                    ? 'Silakan terapkan filter untuk menampilkan data' 
                                                    : 'Tidak ada data yang sesuai dengan filter'}
                                            </td>
                                        </tr>
                                    ) : (
                                        rows.map((row, idx) => {
                                            const kunjungan = formatDateTime(row.tanggal_kujungan);
                                            const perawat = formatDateTime(row.so_perawat?.created_at);
                                            const panggil = formatDateTime(row.pelayanan_statuses?.waktu_panggil_dokter);
                                            const dokter = formatDateTime(row.soap_dokter?.created_at);
                                            const apotek = formatDateTime(row.apoteks?.[0]?.created_at);

                                            return (
                                                <tr key={row.id} className="border-b hover:bg-muted/20">
                                                    <td className="p-2 text-center border">{(currentPage - 1) * perPage + idx + 1}</td>
                                                    <td className="p-2 text-center border font-mono">{row.pasien?.no_rm || '-'}</td>
                                                    <td className="p-2 text-left border">{row.pasien?.nama || '-'}</td>
                                                    <td className="p-2 text-center border font-mono">{row.nomor_register || '-'}</td>
                                                    <td className="p-2 text-center border">
                                                        {row.pasien?.seks === '1'
                                                            ? 'Laki-laki'
                                                            : row.pasien?.seks === '2'
                                                            ? 'Perempuan'
                                                            : '-'
                                                        }
                                                    </td>
                                                    <td className="p-2 text-center border">{kunjungan.date}</td>
                                                    <td className="p-2 text-center border">{kunjungan.time}</td>
                                                    <td className="p-2 text-left border">{row.poli?.nama || '-'}</td>
                                                    <td className="p-2 text-left border">{row.dokter?.namauser?.name || row.dokter?.nama || '-'}</td>
                                                    <td className="p-2 text-left border">{row.penjamin?.nama || '-'}</td>
                                                    <td className="p-2 text-center border">
                                                        <Badge className="bg-blue-100 text-blue-800 border-blue-300">{row.antrian || '-'}</Badge>
                                                    </td>
                                                    <td className="p-2 text-center border text-xs">{perawat.date}</td>
                                                    <td className="p-2 text-center border text-xs">{perawat.time}</td>
                                                    <td className="p-2 text-center border text-xs">{panggil.date}</td>
                                                    <td className="p-2 text-center border text-xs">{panggil.time}</td>
                                                    <td className="p-2 text-center border text-xs">{dokter.date}</td>
                                                    <td className="p-2 text-center border text-xs">{dokter.time}</td>
                                                    <td className="p-2 text-center border text-xs">{apotek.date}</td>
                                                    <td className="p-2 text-center border text-xs">{apotek.time}</td>
                                                </tr>
                                            );
                                        })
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
