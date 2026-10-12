import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { router, usePage } from '@inertiajs/react';
import { useState } from 'react';

// Layout imports
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';

// -----------------------
// Laporan Keuangan Klinik
// -----------------------
interface KeuanganRow {
    bulan: string;
    bulan_id: number;
    total_pendapatan: number | string;
    total_pengeluaran: number | string;
    saldo: number | string;
}

const formatRupiah = (amount: number | string) => {
    const num = typeof amount === 'string' ? parseFloat(amount) : amount;
    if (isNaN(num)) return 'Rp 0';
    return 'Rp ' + num.toLocaleString('id-ID');
};

type PageProps = {
    title: string;
    data: KeuanganRow[];
    year: string;
};

const KeuanganKlinik = () => {
    const { props } = usePage<PageProps>();
    const [year, setYear] = useState(props.year || new Date().getFullYear().toString());

    const handleFilter = () => {
        router.get(route('laporan.keuangan.keuangan-klinik'), { year }, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const handleReset = () => {
        setYear(new Date().getFullYear().toString());
        router.get(route('laporan.keuangan.keuangan-klinik'), {}, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const handleExport = () => {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = route('laporan.keuangan.keuangan-klinik.export');

        // CSRF Token
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const tokenInput = document.createElement('input');
        tokenInput.type = 'hidden';
        tokenInput.name = '_token';
        tokenInput.value = csrfToken;
        form.appendChild(tokenInput);

        // Add year
        const yearInput = document.createElement('input');
        yearInput.type = 'hidden';
        yearInput.name = 'year';
        yearInput.value = year;
        form.appendChild(yearInput);

        document.body.appendChild(form);
        form.submit();
        document.body.removeChild(form);
    };

    const breadcrumbsLap: BreadcrumbItem[] = [
        { title: 'Laporan', href: '' },
        { title: 'Keuangan', href: '' },
        { title: 'Keuangan Klinik', href: '' },
    ];

    const data = Array.isArray(props?.data) ? props.data : [];

    // Calculate running saldo
    let saldoAwal = 0;
    const dataWithSaldo = data.map((row) => {
        const pendapatan = typeof row.total_pendapatan === 'string' ? parseFloat(row.total_pendapatan) : row.total_pendapatan;
        const pengeluaran = typeof row.total_pengeluaran === 'string' ? parseFloat(row.total_pengeluaran) : row.total_pengeluaran;
        const saldoAwalBulan = saldoAwal;
        const saldoAkhir = saldoAwal + pendapatan - pengeluaran;
        saldoAwal = saldoAkhir;
        
        return {
            ...row,
            saldo_awal: saldoAwalBulan,
            saldo_akhir: saldoAkhir,
        };
    });

    return (
        <AppLayout breadcrumbs={breadcrumbsLap}>
            <div className="px-4 py-6 sm:px-6 lg:px-8">
                <Card>
                    <CardHeader>
                        <CardTitle>Laporan Keuangan Klinik</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div className="mb-4 grid grid-cols-1 gap-4 md:grid-cols-4">
                            <div>
                                <label className="mb-1 block text-sm font-medium">Tahun</label>
                                <Input
                                    type="number"
                                    value={year}
                                    onChange={(e) => setYear(e.target.value)}
                                    placeholder="2025"
                                    min="2000"
                                    max="2100"
                                />
                            </div>
                            <div className="flex items-end justify-end gap-2 md:col-span-3">
                                <Button variant="outline" onClick={handleReset}>
                                    Reset
                                </Button>
                                <Button onClick={handleFilter}>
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

                        <div className="overflow-x-auto">
                            <table className="w-full border-collapse">
                                <thead>
                                    <tr className="bg-muted">
                                        <th className="border p-2 text-center text-sm font-semibold">Bulan</th>
                                        <th className="border p-2 text-center text-sm font-semibold">Total Pendapatan</th>
                                        <th className="border p-2 text-center text-sm font-semibold">Total Pengeluaran</th>
                                        <th className="border p-2 text-center text-sm font-semibold">Saldo Awal</th>
                                        <th className="border p-2 text-center text-sm font-semibold">Saldo Akhir</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {data.length === 0 ? (
                                        <tr>
                                            <td colSpan={5} className="p-6 text-center text-muted-foreground">
                                                Silakan pilih tahun untuk menampilkan data
                                            </td>
                                        </tr>
                                    ) : (
                                        dataWithSaldo.map((row, idx) => (
                                            <tr key={idx} className="border-b">
                                                <td className="border p-2 text-center text-sm">{row.bulan}</td>
                                                <td className="border p-2 text-right text-sm">{formatRupiah(row.total_pendapatan)}</td>
                                                <td className="border p-2 text-right text-sm">{formatRupiah(row.total_pengeluaran)}</td>
                                                <td className="border p-2 text-right text-sm">{formatRupiah(row.saldo_awal)}</td>
                                                <td className="border p-2 text-right text-sm">{formatRupiah(row.saldo_akhir)}</td>
                                            </tr>
                                        ))
                                    )}
                                </tbody>
                            </table>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
};

export default KeuanganKlinik;
