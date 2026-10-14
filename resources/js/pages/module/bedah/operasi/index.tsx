import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Head, router, usePage } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';
import { Plus, Timer } from 'lucide-react';
import { useState } from 'react';

interface Operasi {
    id: number;
    nama_operasi: string;
    jenis_operasi: string | null;
    golongan_operasi: string | null;
    tanggal_mulai: string;
    tanggal_selesai: string | null;
    durasi_menit: number | null;
    status: string;
    pasien: { nama: string; no_rm: string } | null;
}

interface PageProps {
    operasian: {
        data: Operasi[];
        last_page: number;
        current_page: number;
        total: number;
    };
    filters: { status: string };
    flash?: { success?: string; error?: string };
}

const STATUS: Record<string, { label: string; varian: 'default' | 'secondary' | 'destructive' | 'outline' }> = {
    dijadwalkan: { label: 'Dijadwalkan', varian: 'secondary' },
    dalam_proses: { label: 'Dalam Proses', varian: 'default' },
    selesai: { label: 'Selesai', varian: 'outline' },
    batal: { label: 'Batal', varian: 'destructive' },
};

const GOLONGAN: Record<string, string> = {
    elective: 'Elektif',
    emergency: 'Emergency',
    cito: 'Cito',
};

function Index() {
    const { operasian, filters, flash } = usePage().props as unknown as PageProps;

    const statusInfo = (status: string) => STATUS[status] ?? { label: status, varian: 'outline' as const };

    return (
        <>
            <Head title="Operasi" />

            <div className="space-y-4">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-semibold">Bedah</h1>
                        <p className="text-sm text-muted-foreground">Durasi dihitung server dari waktu mulai dan selesai; implan wajib nomor seri.</p>
                    </div>
                    <Button onClick={() => router.visit('/bedah/operasi/create')}>
                        <Plus className="mr-2 h-4 w-4" /> Jadwalkan Operasi
                    </Button>
                </div>

                {flash?.success && <p className="text-sm text-emerald-700">{flash.success}</p>}
                {flash?.error && <p className="text-sm text-destructive">{flash.error}</p>}

                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">Daftar Operasi</CardTitle>
                    </CardHeader>
                    <CardContent className="pt-6">
                        {operasian.data.length === 0 ? (
                            <p className="text-sm text-muted-foreground">Belum ada operasi.</p>
                        ) : (
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Pasien</TableHead>
                                        <TableHead>Nama Operasi</TableHead>
                                        <TableHead>Golongan</TableHead>
                                        <TableHead>Mulai</TableHead>
                                        <TableHead>Durasi</TableHead>
                                        <TableHead>Status</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {operasian.data.map((o) => {
                                        const info = statusInfo(o.status);

                                        return (
                                            <TableRow key={o.id} className="cursor-pointer" onClick={() => router.get(`/bedah/operasi/${o.id}`)}>
                                                <TableCell>
                                                    {o.pasien?.nama ?? '-'}
                                                    <span className="block text-xs text-muted-foreground">{o.pasien?.no_rm ?? '-'}</span>
                                                </TableCell>
                                                <TableCell>{o.nama_operasi}</TableCell>
                                                <TableCell>{GOLONGAN[o.golongan_operasi ?? ''] ?? '-'}</TableCell>
                                                <TableCell>{o.tanggal_mulai}</TableCell>
                                                <TableCell>
                                                    {o.durasi_menit !== null ? (
                                                        <span className="font-mono">
                                                            <Timer className="mr-1 inline h-3 w-3" />
                                                            {o.durasi_menit} mnt
                                                        </span>
                                                    ) : (
                                                        '-'
                                                    )}
                                                </TableCell>
                                                <TableCell>
                                                    <Badge variant={info.varian}>{info.label}</Badge>
                                                </TableCell>
                                            </TableRow>
                                        );
                                    })}
                                </TableBody>
                            </Table>
                        )}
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