import { Head, router, usePage } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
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

    const aksi = (id: number, url: string) => router.post(url, {}, {
        preserveState: true,
        onFinish: () => router.visit('/anjungan', { preserveState: true }),
    });

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Anjungan Mandiri" />
            <div className="flex h-full min-0 flex-1 flex-col gap-4 p-4">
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
