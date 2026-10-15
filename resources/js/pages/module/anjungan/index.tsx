import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, router, usePage } from '@inertiajs/react';
import { useState } from 'react';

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
    flash?: { success?: string; error?: string };
} & Record<string, unknown>;

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Anjungan', href: '/anjungan' },
    { title: 'Kios Antrean', href: '/anjungan' },
];

export default function Page() {
    const { daftar, polis, flash } = usePage<PageProps>().props;
    const baris = daftar?.data ?? [];
    const [noRm, setNoRm] = useState('');
    const [jenisCheckin, setJenisCheckin] = useState('loket');
    const [bukaManual, setBukaManual] = useState(false);
    const [manualNama, setManualNama] = useState('');
    const [manualJenis, setManualJenis] = useState('loket');
    const [manualPoli, setManualPoli] = useState('');

    const aksi = (id: number, url: string) =>
        router.post(
            url,
            {},
            {
                preserveState: true,
                onFinish: () => router.visit('/anjungan', { preserveState: true }),
            },
        );

    const posisi = (id: number) =>
        router.get(
            `/anjungan/${id}/posisi`,
            {},
            {
                preserveState: true,
                onFinish: () => router.visit('/anjungan', { preserveState: true }),
            },
        );

    const checkin = () => {
        if (!noRm.trim()) return;
        router.post(
            '/anjungan/checkin',
            { no_rm: noRm.trim(), jenis: jenisCheckin },
            {
                preserveState: true,
                onFinish: () => router.visit('/anjungan', { preserveState: true }),
            },
        );
    };

    const panggilBerikutnya = () =>
        router.post(
            '/anjungan/berikutnya',
            {},
            {
                preserveState: true,
                onFinish: () => router.visit('/anjungan', { preserveState: true }),
            },
        );

    const daftarManual = () => {
        router.post(
            '/anjungan',
            {
                jenis: manualJenis,
                poli_id: manualPoli ? Number(manualPoli) : null,
                nama_pasien: manualNama.trim() || null,
            },
            {
                preserveState: true,
                onSuccess: () => {
                    setBukaManual(false);
                    setManualNama('');
                },
                onFinish: () => router.visit('/anjungan', { preserveState: true }),
            },
        );
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Anjungan Mandiri" />
            <div className="min-0 flex h-full flex-1 flex-col gap-4 p-4">
                {flash?.success && (
                    <Card className="border-emerald-500/30 bg-emerald-500/10">
                        <CardContent className="p-3 text-sm text-emerald-600 dark:text-emerald-400">{flash.success}</CardContent>
                    </Card>
                )}
                {flash?.error && (
                    <Card className="border-red-500/30 bg-red-500/10">
                        <CardContent className="p-3 text-sm text-red-600 dark:text-red-400">{flash.error}</CardContent>
                    </Card>
                )}
                <Card>
                    <CardHeader>
                        <CardTitle>Check-in Mandiri</CardTitle>
                        <CardDescription>Pasien mengetik nomor RM — nama diambil dari data pasien, lalu nomor antrean diterbitkan.</CardDescription>
                    </CardHeader>
                    <CardContent className="flex flex-wrap items-end gap-2">
                        <div className="flex flex-col gap-1">
                            <label className="text-xs text-muted-foreground" htmlFor="anjungan-no-rm">
                                Nomor RM
                            </label>
                            <Input
                                id="anjungan-no-rm"
                                value={noRm}
                                onChange={(e) => setNoRm(e.target.value)}
                                placeholder="cth. 000123"
                                className="w-48"
                            />
                        </div>
                        <div className="flex flex-col gap-1">
                            <label className="text-xs text-muted-foreground" htmlFor="anjungan-jenis">
                                Tujuan
                            </label>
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
                        <Button variant="outline" onClick={panggilBerikutnya}>
                            Panggil Berikutnya
                        </Button>
                        <Button variant="outline" onClick={() => setBukaManual(!bukaManual)}>
                            {bukaManual ? 'Tutup Manual' : 'Daftar Manual'}
                        </Button>
                    </CardContent>
                    {bukaManual && (
                        <CardContent className="flex flex-wrap items-end gap-2 border-t pt-3">
                            <div className="flex flex-col gap-1">
                                <label className="text-xs text-muted-foreground" htmlFor="anjungan-nama">
                                    Nama pasien (walk-in)
                                </label>
                                <Input
                                    id="anjungan-nama"
                                    value={manualNama}
                                    onChange={(e) => setManualNama(e.target.value)}
                                    placeholder="Nama tanpa RM"
                                    className="w-48"
                                />
                            </div>
                            <div className="flex flex-col gap-1">
                                <label className="text-xs text-muted-foreground" htmlFor="anjungan-mjenis">
                                    Tujuan
                                </label>
                                <select
                                    id="anjungan-mjenis"
                                    value={manualJenis}
                                    onChange={(e) => setManualJenis(e.target.value)}
                                    className="h-9 rounded-md border border-input bg-background px-2 text-sm"
                                >
                                    <option value="loket">Loket</option>
                                    <option value="poli">Poli</option>
                                    <option value="apotek">Apotek</option>
                                    <option value="lab">Lab</option>
                                </select>
                            </div>
                            <div className="flex flex-col gap-1">
                                <label className="text-xs text-muted-foreground" htmlFor="anjungan-mpoli">
                                    Poli
                                </label>
                                <select
                                    id="anjungan-mpoli"
                                    value={manualPoli}
                                    onChange={(e) => setManualPoli(e.target.value)}
                                    className="h-9 rounded-md border border-input bg-background px-2 text-sm"
                                >
                                    <option value="">Tanpa poli</option>
                                    {(polis ?? []).map((p) => (
                                        <option key={p.id} value={p.id}>
                                            {p.nama}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <Button onClick={daftarManual}>Daftarkan</Button>
                        </CardContent>
                    )}
                </Card>
                <Card>
                    <CardHeader>
                        <CardTitle>Anjungan Mandiri (Kios Antrean)</CardTitle>
                        <CardDescription>Daftar aksi loket/poli/apotek/lab hari ini — panggil, selesai, atau batalkan.</CardDescription>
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
                                {baris.length ? (
                                    baris.map((a) => (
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
                                                    <>
                                                        <Button size="sm" variant="outline" onClick={() => aksi(a.id, `/anjungan/${a.id}/panggil`)}>
                                                            Panggil
                                                        </Button>
                                                        <Button size="sm" variant="outline" onClick={() => posisi(a.id)}>
                                                            Posisi
                                                        </Button>
                                                    </>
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
                                    ))
                                ) : (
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
