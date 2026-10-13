import { Head, usePage } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';

type PageProps = {
    daftar?: {
        data: { id: number; nomor: string; tanggal: string; keterangan: string | null; total_debit: number; total_kredit: number; diposting?: boolean }[];
        links?: { url: string | null; label: string; active: boolean }[];
    };
    coas?: { id: number; kode: string; nama: string; jenis: string }[];
} & Record<string, unknown>;

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Akuntansi', href: '/akuntansi/jurnal' },
    { title: 'Jurnal Umum', href: '/akuntansi/jurnal' },
];

export default function Page() {
    const { daftar, coas } = usePage<PageProps>().props;
    const baris = daftar?.data ?? [];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Jurnal Umum" />
            <div className="flex h-full min-0 flex-1 flex-col gap-4 p-4">
                <Card>
                    <CardHeader>
                        <CardTitle>Jurnal Umum (COA)</CardTitle>
                        <CardDescription>
                            Akuntansi klinik sederhana: jurnal debit/kredit harus seimbang, lalu diposting.
                            Banyak {coas?.length ?? 0} akun COA terdaftar.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Nomor</TableHead>
                                    <TableHead>Tanggal</TableHead>
                                    <TableHead>Keterangan</TableHead>
                                    <TableHead className="text-right">Total debit</TableHead>
                                    <TableHead className="text-right">Total kredit</TableHead>
                                    <TableHead className="text-center">Status</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {baris.length ? baris.map((j) => (
                                    <TableRow key={j.id}>
                                        <TableCell>{j.nomor}</TableCell>
                                        <TableCell>{j.tanggal}</TableCell>
                                        <TableCell>{j.keterangan ?? '-'}</TableCell>
                                        <TableCell className="text-right">{Number(j.total_debit).toLocaleString('id-ID')}</TableCell>
                                        <TableCell className="text-right">{Number(j.total_kredit).toLocaleString('id-ID')}</TableCell>
                                        <TableCell className="text-center">{j.diposting ? 'Diposting' : 'Draf'}</TableCell>
                                    </TableRow>
                                )) : (
                                    <TableRow>
                                        <TableCell colSpan={6} className="text-center text-muted-foreground">
                                            Belum ada jurnal.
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
