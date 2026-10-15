import { Head, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Badge } from '@/components/ui/badge';

type PageProps = {
    daftar?: {
        data: {
            id: number;
            kode_panggil: string;
            jenis: string;
            status: string;
            antrian: string | null;
            nama_pasien?: string | null;
            poli?: { nama?: string } | null;
        }[];
        links?: { url: string | null; label: string; active: boolean }[];
    };
    polis?: { id: number; nama: string; kode: string }[];
} & Record<string, unknown>;

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Anjungan', href: '/anjungan' },
    { title: 'Kios Antrean', href: '/anjungan' },
];

export default function Page() {
    const { daftar, polis } = usePage<PageProps>().props;
    const baris = daftar?.data ?? [];
    const [noRm, setNoRm] = useState('');
    const [jenisCheckin, setJenisCheckin] = useState('loket');

    const aksi = (id: number, url: string) => router.post(url, {}, {
        preserveState: true,
        onFinish: () => router.visit('/anjungan', { preserveState: true }),
    });

    const checkin = () => {
        if (!noRm.trim()) return;
        router.post('/anjungan/checkin', { no_rm: noRm.trim(), jenis: jenisCheckin }, {
            preserveState: true,
            onFinish: () => router.visit('/anjungan', { preserveState: true }),
        });
    };

    const panggilBerikutnya = () => router.post('/anjungan/berikutnya', {}, {
        preserveState: true,
        onFinish: () => router.visit('/anjungan', { preserveState: true }),
    });

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Anjungan Mandiri" />
            <div className="flex h-full min-0 flex-1 flex-col gap-4 p-4">
                <Card>
                    <CardHeader>
                        <CardTitle>Check-in Mandiri</CardTitle>
                        <CardDescription>
                            Pasien mengetik nomor RM — nama diambil dari data pasien, lalu nomor antrean diterbitkan.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="flex flex-wrap items-end gap-2">
                        <div className="flex flex-col gap-1">
                            <label className="text-xs text-muted-foreground" htmlFor="anjungan-no-rm">Nomor RM</label>
                            <Input
                                id="anjungan-no-rm"
                                value={noRm}
                                onChange={(e) => setNoRm(e.target.value)}
                                placeholder="cth. 000123"
                                className="w-48"
                            />
                        </div>
                        <div className="flex flex-col gap-1">
                            <label className="text-xs text-muted-foreground" htmlFor="anjungan-jenis">Tujuan</label>
                            <select
                                id="anjungan-jenis"
                                value={jenisCheckin}
                                onChange={(e) => setJenisCheckin(e.target.value)}
                                className="h-9 rounded-md border border-input bg-background px-2 text-sm"
                            >
                                <option value="loket">Loket</option>
                                <option value="poli">Poli</option>
                                <option value="apotek">Apotek</option>
                                <option value="lab">Lab</option>
                            </select>
                        </div>
                        <Button onClick={checkin}>Check-in</Button>
                        <Button variant="outline" onClick={panggilBerikutnya}>Panggil Berikutnya</Button>
                    </CardContent>
                </Card>
                <Card>
                    <CardHeader>
                        <CardTitle>Anjungan Mandiri (Kios Antrean)</CardTitle>
                        <CardDescription>
                            Daftar aksi loket/poli/apotek/lab hari ini — panggil, selesai, atau batalkan.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Nomor</TableHead>
                                    <TableHead>Pasien</TableHead>
                                    <TableHead>Poli</TableHead>
                                    <TableHead>Jenis</TableHead>
                                    <TableHead className="text-center">Status</TableHead>
                                    <TableHead className="text-right">Aksi</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {baris.length ? baris.map((a) => (
                                    <TableRow key={a.id}>
                                        <TableCell className="font-medium">{a.antrian ?? a.kode_panggil}</TableCell>
                                        <TableCell>{a.nama_pasien ?? '-'}</TableCell>
                                        <TableCell>{a.poli?.nama ?? '-'}</TableCell>
                                        <TableCell>{a.jenis}</TableCell>
                                        <TableCell className="text-center">
                                            <Badge variant="outline">{a.status}</Badge>
                                        </TableCell>
                                        <TableCell className="flex justify-end gap-1">
                                            {a.status === 'menunggu' && (
                                                <Button size="sm" variant="outline" onClick={() => aksi(a.id, `/anjungan/${a.id}/panggil`)}>
                                                    Panggil
                                                </Button>
                                            )}
                                            {(a.status === 'menunggu' || a.status === 'dipanggil') && (
                                                <Button size="sm" variant="outline" onClick={() => aksi(a.id, `/anjungan/${a.id}/selesai`)}>
                                                    Selesai
                                                </Button>
                                            )}
                                            {a.status !== 'selesai' && (
                                                <Button size="sm" variant="outline" onClick={() => aksi(a.id, `/anjungan/${a.id}/batal`)}>
                                                    Batal
                                                </Button>
                                            )}
                                        </TableCell>
                                    </TableRow>
                                )) : (
                                    <TableRow>
                                        <TableCell colSpan={6} className="text-center text-muted-foreground">
                                            Belum ada antrean anjungan hari ini.
                                        </TableCell>
                                    </TableRow>
                                )}
                            </TableBody>
                        </Table>
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}
