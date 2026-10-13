import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Head, Link, router, usePage } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';
import { AlertTriangle, FileText, Plus } from 'lucide-react';
import { useEffect, useState } from 'react';
import { toast } from 'sonner';

interface Pasien {
    id: number;
    nama: string;
    no_rm: string;
}

interface Pendaftaran {
    id: number;
    nomor_register: string;
    tanggal_kujungan: string;
}

interface LabOrder {
    id: number;
    nomor: string;
    tanggal: string;
    cito: boolean;
    status: string;
    items?: unknown[];
    pasien: Pasien | null;
    pendaftaran: Pendaftaran | null;
}

interface PageProps {
    orders: {
        data: LabOrder[];
        current_page: number;
        last_page: number;
        links?: { url: string | null; label: string; active: boolean }[];
    };
    filters: { status: string; cari: string };
    flash?: { success?: string; error?: string };
}

const STATUS_LABEL: Record<string, string> = {
    draft: 'Draf',
    dikirim: 'Dikirim',
    sedang_diproses: 'Sedang Diproses',
    selesai: 'Selesai',
    dibatalkan: 'Dibatalkan',
};

const STATUS_WARNA: Record<string, string> = {
    draft: 'bg-gray-100 text-gray-700',
    dikirim: 'bg-blue-100 text-blue-700',
    sedang_diproses: 'bg-amber-100 text-amber-700',
    selesai: 'bg-emerald-100 text-emerald-700',
    dibatalkan: 'bg-red-100 text-red-700',
};

function Index() {
    const { orders, filters, flash } = usePage().props as unknown as PageProps;
    const [cari, setCari] = useState(filters.cari ?? '');
    const [status, setStatus] = useState(filters.status ?? '');

    useEffect(() => {
        if (flash?.success) toast.success(flash.success);
        if (flash?.error) toast.error(flash.error);
    }, [flash]);

    // Pencarian memakai tombol agar tidak mengirim request tiap ketikan.
    const terapkanFilter = () => {
        router.get(
            '/pelayanan-penunjang/laboratorium',
            { cari: cari || undefined, status: status || undefined },
            { preserveState: true, replace: true },
        );
    };

    return (
        <>
            <Head title="Laboratorium" />

            <div className="space-y-4">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-semibold">Laboratorium</h1>
                        <p className="text-sm text-muted-foreground">
                            Order dan hasil pemeriksaan laboratorium
                        </p>
                    </div>
                    <Button asChild>
                        <Link href="/pelayanan-penunjang/laboratorium/create">
                            <Plus className="mr-2 h-4 w-4" />
                            Order Baru
                        </Link>
                    </Button>
                </div>

                <Card>
                    <CardContent className="flex flex-wrap items-end gap-3 pt-6">
                        <div className="min-w-64 flex-1">
                            <label className="text-sm font-medium">Cari pasien</label>
                            <Input
                                value={cari}
                                onChange={(e) => setCari(e.target.value)}
                                onKeyDown={(e) => {
                                    if (e.key === 'Enter') terapkanFilter();
                                }}
                                placeholder="Nama atau nomor rekam medis"
                                className="mt-1"
                            />
                        </div>
                        <div className="w-56">
                            <label className="text-sm font-medium">Status</label>
                            <Select
                                value={status || 'semua'}
                                onValueChange={(nilai) => {
                                    const tentukan = nilai === 'semua' ? '' : nilai;

                                    setStatus(tentukan);
                                    router.get(
                                        '/pelayanan-penunjang/laboratorium',
                                        { cari: cari || undefined, status: tentukan || undefined },
                                        { preserveState: true, replace: true },
                                    );
                                }}
                            >
                                <SelectTrigger className="mt-1">
                                    <SelectValue placeholder="Semua status" />
                                </SelectTrigger>
                                <SelectContent>
                                    {/* Radix melarang value="" pada SelectItem —
                                        pakai sentinel 'semua' untuk opsi tanpa filter. */}
                                    <SelectItem value="semua">Semua status</SelectItem>
                                    {Object.entries(STATUS_LABEL).map(([nilai, label]) => (
                                        <SelectItem key={nilai} value={nilai}>
                                            {label}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>
                        <Button variant="secondary" onClick={terapkanFilter}>
                            Terapkan
                        </Button>
                    </CardContent>
                </Card>

                <Card>
                    <CardContent className="pt-6">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Nomor</TableHead>
                                    <TableHead>Pasien</TableHead>
                                    <TableHead>Waktu Kunjungan</TableHead>
                                    <TableHead>Status</TableHead>
                                    <TableHead className="text-right">Aksi</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {orders.data.length === 0 ? (
                                    <TableRow>
                                        <TableCell colSpan={5} className="text-center text-muted-foreground">
                                            Belum ada order laboratorium.
                                        </TableCell>
                                    </TableRow>
                                ) : (
                                    orders.data.map((order) => (
                                        <TableRow key={order.id}>
                                            <TableCell className="font-mono text-sm">
                                                {order.nomor}
                                                {order.cito && (
                                                    <span className="ml-2 inline-flex items-center gap-1 text-xs font-semibold text-red-600">
                                                        <AlertTriangle className="h-3 w-3" />CITO
                                                    </span>
                                                )}
                                            </TableCell>
                                            <TableCell>
                                                <div className="font-medium">{order.pasien?.nama ?? '-'}</div>
                                                <div className="text-xs text-muted-foreground">
                                                    {order.pasien?.no_rm ?? '-'}
                                                </div>
                                            </TableCell>
                                            <TableCell className="text-sm">
                                                {order.pendaftaran?.tanggal_kujungan ?? '-'}
                                            </TableCell>
                                            <TableCell>
                                                <Badge className={STATUS_WARNA[order.status] ?? ''}>
                                                    {STATUS_LABEL[order.status] ?? order.status}
                                                </Badge>
                                            </TableCell>
                                            <TableCell className="text-right">
                                                <Button variant="ghost" size="sm" asChild>
                                                    <Link href={`/pelayanan-penunjang/laboratorium/${order.id}`}>
                                                        <FileText className="mr-2 h-4 w-4" />
                                                        Detail
                                                    </Link>
                                                </Button>
                                            </TableCell>
                                        </TableRow>
                                    ))
                                )}
                            </TableBody>
                        </Table>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}


export default function BungkusIndex(props: Record<string, unknown>): React.JSX.Element {
    const isi = Index();
    return (
            <AppLayout>
                <div className="flex h-full min-0 flex-1 flex-col gap-4 p-4">
                    {isi}
                </div>
            </AppLayout>
        );
}