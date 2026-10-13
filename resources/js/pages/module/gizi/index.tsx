import { Head, usePage } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Badge } from '@/components/ui/badge';

type PageProps = {
    menus?: { id: number; nama: string; hari: string; jenis: string; harga: number }[];
    daftar?: {
        data: { id: number; pasien: string | null; tanggal: string; menu?: { nama: string; hari: string } | null; label: string | null; jumlah: number }[];
        links?: { url: string | null; label: string; active: boolean }[];
    };
} & Record<string, unknown>;

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Gizi', href: '/gizi' },
    { title: 'Menu & Pesanan', href: '/gizi' },
];

export default function Page() {
    const { menus, daftar } = usePage<PageProps>().props;
    const baris = daftar?.data ?? [];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Gizi Pasien" />
            <div className="flex h-full min-0 flex-1 flex-col gap-4 p-4">
                <Card>
                    <CardHeader>
                        <CardTitle>Menu Makanan Klinik</CardTitle>
                        <CardDescription>
                            Master menu per hari (senin-minggu) — dipakai ketika pasien dipesan makanan.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="flex flex-wrap gap-1">
                        {(menus ?? []).length ? (
                            (menus ?? []).map((m) => (
                                <Badge key={m.id} variant="outline">
                                    {m.hari} · {m.nama} · Rp {Number(m.harga).toLocaleString('id-ID')}
                                </Badge>
                            ))
                        ) : (
                            <span className="text-sm text-muted-foreground">Belum ada menu.</span>
                        )}
                    </CardContent>
                </Card>
                <Card>
                    <CardHeader>
                        <CardTitle>Pesanan Hari Ini</CardTitle>
                        <CardDescription>Total {baris.length} pesanan.</CardDescription>
                    </CardHeader>
                    <CardContent>
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Pasien</TableHead>
                                    <TableHead>Menu</TableHead>
                                    <TableHead>Label</TableHead>
                                    <TableHead className="text-center">Jumlah</TableHead>
                                    <TableHead>Tanggal</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {baris.length ? baris.map((p) => (
                                    <TableRow key={p.id}>
                                        <TableCell>{p.pasien ?? '-'}</TableCell>
                                        <TableCell>{p.menu?.nama ?? '-'}</TableCell>
                                        <TableCell>{p.label ?? '-'}</TableCell>
                                        <TableCell className="text-center">{p.jumlah}</TableCell>
                                        <TableCell>{p.tanggal}</TableCell>
                                    </TableRow>
                                )) : (
                                    <TableRow>
                                        <TableCell colSpan={5} className="text-center text-muted-foreground">
                                            Belum ada pesanan hari ini.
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
