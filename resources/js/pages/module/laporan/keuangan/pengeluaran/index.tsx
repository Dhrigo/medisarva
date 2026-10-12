import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { router, usePage } from '@inertiajs/react';
import { useState } from 'react';

// Layout imports
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';

// -----------------------
// Laporan Pengeluaran Klinik
// -----------------------
interface PengeluaranRow {
    tanggal: string;
    nomor_faktur: string;
    kategori: string;
    supplier: string;
    jumlah: number | string;
    keterangan: string;
}

const formatRupiah = (amount: number | string) => {
    const num = typeof amount === 'string' ? parseFloat(amount) : amount;
    if (isNaN(num)) return 'Rp 0';
    return 'Rp ' + num.toLocaleString('id-ID');
};

const formatDate = (dateStr: string) => {
    if (!dateStr) return '-';
    const date = new Date(dateStr);
    return date.toLocaleDateString('id-ID');
};

const formatKategori = (kategori: string) => {
    if (!kategori || kategori === '-') return 'Lainnya';
    
    const kategoriMap: Record<string, string> = {
        'obat_klinik': 'Obat Klinik',
        'inventaris_klinik': 'Inventaris Klinik',
        'obat': 'Obat',
        'inventaris': 'Inventaris',
    };
    
    return kategoriMap[kategori.toLowerCase()] || kategori;
};

type PageProps = {
    title: string;
    data: PengeluaranRow[];
    summary: Record<string, number>;
    pagination?: {
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
        from: number | null;
        to: number | null;
    };
    filters: {
        frekuensi: string;
        tanggal?: string;
        bulan?: string;
        tahun?: string;
    };
};

const PengeluaranKlinik = () => {
    const { props } = usePage<PageProps>();
    const [frekuensi, setFrekuensi] = useState(props.filters?.frekuensi || 'harian');
    const [tanggal, setTanggal] = useState(props.filters?.tanggal || '');
    const [bulan, setBulan] = useState(props.filters?.bulan || '');
    const [tahun, setTahun] = useState(props.filters?.tahun || '');

    const handleFilter = (page = 1) => {
        const params: any = { load: 1, frekuensi, page };
        if (frekuensi === 'harian' && tanggal) {
            params.tanggal = tanggal;
        } else if (frekuensi === 'bulanan') {
            if (bulan) params.bulan = bulan;
            if (tahun) params.tahun = tahun;
        }

        router.get(route('laporan.keuangan.pengeluaran'), params, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const handleReset = () => {
        setFrekuensi('harian');
        setTanggal('');
        setBulan('');
        setTahun('');
        router.get(route('laporan.keuangan.pengeluaran'), {}, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const handleExport = () => {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = route('laporan.keuangan.pengeluaran.export');

        // CSRF Token
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const tokenInput = document.createElement('input');
        tokenInput.type = 'hidden';
        tokenInput.name = '_token';
        tokenInput.value = csrfToken;
        form.appendChild(tokenInput);

        // Add filters
        const frekuensiInput = document.createElement('input');
        frekuensiInput.type = 'hidden';
        frekuensiInput.name = 'frekuensi';
        frekuensiInput.value = frekuensi;
        form.appendChild(frekuensiInput);

        if (frekuensi === 'harian' && tanggal) {
            const tanggalInput = document.createElement('input');
            tanggalInput.type = 'hidden';
            tanggalInput.name = 'tanggal';
            tanggalInput.value = tanggal;
            form.appendChild(tanggalInput);
        } else if (frekuensi === 'bulanan') {
            if (bulan) {
                const bulanInput = document.createElement('input');
                bulanInput.type = 'hidden';
                bulanInput.name = 'bulan';
                bulanInput.value = bulan;
                form.appendChild(bulanInput);
            }
            if (tahun) {
                const tahunInput = document.createElement('input');
                tahunInput.type = 'hidden';
                tahunInput.name = 'tahun';
                tahunInput.value = tahun;
                form.appendChild(tahunInput);
            }
        }

        document.body.appendChild(form);
        form.submit();
        document.body.removeChild(form);
    };

    const breadcrumbsLap: BreadcrumbItem[] = [
        { title: 'Laporan', href: '' },
        { title: 'Keuangan', href: '' },
        { title: 'Pengeluaran', href: '' },
    ];

    const data = Array.isArray(props?.data) ? props.data : [];
    
    // Use summary from backend (calculated from all data, not just paginated)
    const summary = props?.summary || {};
    const totalPengeluaran = Object.values(summary).reduce((acc, val) => acc + val, 0);

    return (
        <AppLayout breadcrumbs={breadcrumbsLap}>
            <div className="px-4 py-6 sm:px-6 lg:px-8">
                <Card>
                    <CardHeader>
                        <CardTitle className="text-center">LAPORAN PENGELUARAN KLINIK</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div className="mb-6">
                            <Label className="mb-2 block font-semibold">PILIH FREKUENSI</Label>
                            <div className="grid grid-cols-1 gap-4 md:grid-cols-6">
                                <div>
                                    <Label className="mb-1 block text-sm">Frekuensi</Label>
                                    <Select value={frekuensi} onValueChange={(v) => setFrekuensi(v)}>
                                        <SelectTrigger>
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="harian">Harian</SelectItem>
                                            <SelectItem value="bulanan">Bulanan</SelectItem>
                                        </SelectContent>
                                    </Select>
                                </div>

                                {frekuensi === 'harian' && (
                                    <div>
                                        <Label className="mb-1 block text-sm">Pilih Tanggal</Label>
                                        <Input
                                            type="date"
                                            value={tanggal}
                                            onChange={(e) => setTanggal(e.target.value)}
                                            className="dark:[&::-webkit-calendar-picker-indicator]:invert"
                                        />
                                    </div>
                                )}

                                {frekuensi === 'bulanan' && (
                                    <>
                                        <div>
                                            <Label className="mb-1 block text-sm">Pilih Bulan</Label>
                                            <Select value={bulan} onValueChange={(v) => setBulan(v)}>
                                                <SelectTrigger>
                                                    <SelectValue placeholder="Pilih Bulan" />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    <SelectItem value="01">Januari</SelectItem>
                                                    <SelectItem value="02">Februari</SelectItem>
                                                    <SelectItem value="03">Maret</SelectItem>
                                                    <SelectItem value="04">April</SelectItem>
                                                    <SelectItem value="05">Mei</SelectItem>
                                                    <SelectItem value="06">Juni</SelectItem>
                                                    <SelectItem value="07">Juli</SelectItem>
                                                    <SelectItem value="08">Agustus</SelectItem>
                                                    <SelectItem value="09">September</SelectItem>
                                                    <SelectItem value="10">Oktober</SelectItem>
                                                    <SelectItem value="11">November</SelectItem>
                                                    <SelectItem value="12">Desember</SelectItem>
                                                </SelectContent>
                                            </Select>
                                        </div>
                                        <div>
                                            <Label className="mb-1 block text-sm">Pilih Tahun</Label>
                                            <Input
                                                type="number"
                                                value={tahun}
                                                onChange={(e) => setTahun(e.target.value)}
                                                placeholder="Tahun"
                                                min="2000"
                                                max="2100"
                                            />
                                        </div>
                                    </>
                                )}

                                <div className={`flex items-end justify-end gap-2 ${frekuensi === 'harian' ? 'md:col-span-4' : 'md:col-span-3'}`}>
                                    <Button variant="outline" onClick={handleReset}>
                                        Reset
                                    </Button>
                                    <Button onClick={() => handleFilter()}>
                                        Filter
                                    </Button>
                                    <Button 
                                        variant="outline" 
                                        onClick={handleExport}
                                        disabled={data.length === 0}
                                    >
                                        Export Excel
                                    </Button>
                                </div>
                            </div>
                        </div>

                        <div className="overflow-x-auto">
                            <table className="w-full border-collapse">
                                <thead>
                                    <tr className="bg-muted">
                                        <th className="border p-2 text-center text-sm font-semibold">Tanggal</th>
                                        <th className="border p-2 text-center text-sm font-semibold">Nomor Faktur</th>
                                        <th className="border p-2 text-center text-sm font-semibold">Kategori Pengeluaran</th>
                                        <th className="border p-2 text-center text-sm font-semibold">Supplier</th>
                                        <th className="border p-2 text-center text-sm font-semibold">Jumlah</th>
                                        <th className="border p-2 text-center text-sm font-semibold">Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {data.length === 0 ? (
                                        <tr>
                                            <td colSpan={6} className="p-6 text-center text-muted-foreground">
                                                Silakan pilih frekuensi dan tanggal untuk menampilkan data
                                            </td>
                                        </tr>
                                    ) : (
                                        data.map((row, idx) => (
                                            <tr key={idx} className="border-b">
                                                <td className="border p-2 text-center text-sm">{formatDate(row.tanggal)}</td>
                                                <td className="border p-2 text-center text-sm">{row.nomor_faktur}</td>
                                                <td className="border p-2 text-sm">{formatKategori(row.kategori)}</td>
                                                <td className="border p-2 text-sm">{row.supplier}</td>
                                                <td className="border p-2 text-right text-sm">{formatRupiah(row.jumlah)}</td>
                                                <td className="border p-2 text-sm">{row.keterangan}</td>
                                            </tr>
                                        ))
                                    )}
                                </tbody>
                            </table>
                        </div>

                        {props.pagination && (
                            <div className="mt-4 flex items-center justify-between">
                                <div className="text-sm text-muted-foreground">
                                    Menampilkan {props.pagination.from} - {props.pagination.to} dari {props.pagination.total} data
                                </div>
                                <div className="flex gap-2">
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        onClick={() => handleFilter(props.pagination!.current_page - 1)}
                                        disabled={props.pagination.current_page === 1}
                                    >
                                        Previous
                                    </Button>
                                    <div className="flex items-center gap-1">
                                        {Array.from({ length: props.pagination.last_page }, (_, i) => i + 1)
                                            .filter(page => {
                                                const current = props.pagination!.current_page;
                                                return page === 1 || page === props.pagination!.last_page || 
                                                       (page >= current - 1 && page <= current + 1);
                                            })
                                            .map((page, idx, arr) => {
                                                const prevPage = arr[idx - 1];
                                                const showEllipsis = prevPage && page - prevPage > 1;
                                                return (
                                                    <div key={page} className="flex items-center">
                                                        {showEllipsis && <span className="px-2">...</span>}
                                                        <Button
                                                            variant={page === props.pagination!.current_page ? 'default' : 'outline'}
                                                            size="sm"
                                                            onClick={() => handleFilter(page)}
                                                        >
                                                            {page}
                                                        </Button>
                                                    </div>
                                                );
                                            })}
                                    </div>
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        onClick={() => handleFilter(props.pagination!.current_page + 1)}
                                        disabled={props.pagination.current_page === props.pagination.last_page}
                                    >
                                        Next
                                    </Button>
                                </div>
                            </div>
                        )}

                        {data.length > 0 && (
                            <div className="mt-6">
                                <h3 className="mb-3 text-lg font-semibold">Ringkasan Pengeluaran</h3>
                                <div className="overflow-x-auto">
                                    <table className="w-full border-collapse">
                                        <thead>
                                            <tr className="bg-muted">
                                                <th className="border p-2 text-left text-sm font-semibold">Kategori</th>
                                                <th className="border p-2 text-right text-sm font-semibold">Total</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            {Object.entries(summary).map(([kategori, total]) => (
                                                <tr key={kategori} className="border-b">
                                                    <td className="border p-2 text-sm">{formatKategori(kategori)}</td>
                                                    <td className="border p-2 text-right text-sm font-medium">{formatRupiah(total)}</td>
                                                </tr>
                                            ))}
                                            <tr className="bg-muted font-bold">
                                                <td className="border p-2 text-sm">TOTAL PENGELUARAN</td>
                                                <td className="border p-2 text-right text-sm">{formatRupiah(totalPengeluaran)}</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        )}
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
};

export default PengeluaranKlinik;
