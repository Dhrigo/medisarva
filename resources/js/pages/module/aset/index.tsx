import { Head, usePage } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';

type PageProps = {
    daftar?: {
        data: { id: number; nomor: string; nama: string; kategori: string; harga_beli: number; umur_tahun: number | null; dipakai: boolean; lokasi?: string | null; kondisi?: string | null }[];
        links?: { url: string | null; label: string; active: boolean }[];
    };
    asetsPindah?: { id: number; lokasi_baru: string; tanggal: string; aset?: { nomor: string; nama: string } }[];
    opnames?: { id: number; tanggal: string; fisik_ada: boolean; kondisi: string; petugas?: string | null; aset?: { nomor: string; nama: string } }[];
} & Record<string, unknown>;

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Aset', href: '/aset' },
    { title: 'Inventaris', href: '/aset' },
];

export default function Page() {
    const { daftar, asetsPindah, opnames } = usePage<PageProps>().props;
    const baris = daftar?.data ?? [];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Aset Klinik" />
            <div className="flex h-full min-0 flex-1 flex-col gap-4 p-4">
                <Card>
                    <CardHeader>
                        <CardTitle>Aset Klinik (Inventaris)</CardTitle>
                        <CardDescription>
                            Daftar aset dengan depresiasi sederhana (5%/tahun, maks 20 tahun) beserta riwayat pindah lokasi
                            {asetsPindah?.length ? ` — ${asetsPindah.length} terakhir` : ''}.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Nomor</TableHead>
                                    <TableHead>Nama</TableHead>
                                    <TableHead>Kategori</TableHead>
                                    <TableHead>Lokasi</TableHead>
                                    <TableHead>Kondisi</TableHead>
                                    <TableHead className="text-right">Harga beli</TableHead>
                                    <TableHead className="text-center">Umur</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {baris.length ? baris.map((a) => (
                                    <TableRow key={a.id}>
                                        <TableCell>{a.nomor}</TableCell>
                                        <TableCell>{a.nama}</TableCell>
                                        <TableCell>{a.kategori}</TableCell>
                                        <TableCell>{a.lokasi ?? '-'}</TableCell>
                                        <TableCell>{a.kondisi ?? 'baik'}</TableCell>
                                        <TableCell className="text-right">{Number(a.harga_beli).toLocaleString('id-ID')}</TableCell>
                                        <TableCell className="text-center">{a.umur_tahun ?? '-'}</TableCell>
                                    </TableRow>
                                )) : (
                                    <TableRow>
                                        <TableCell colSpan={7} className="text-center text-muted-foreground">
                                            Belum ada aset terdaftar.
                                        </TableCell>
                                    </TableRow>
                                )}
                            </TableBody>
                        </Table>
                    </CardContent>
                </Card>
                <Card>
                    <CardHeader>
                        <CardTitle>Opname Fisik Terakhir</CardTitle>
                        <CardDescription>
                            Hasil pencocokan fisik aset{opnames?.length ? ` — ${opnames.length} terakhir` : ''}.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Aset</TableHead>
                                    <TableHead>Tanggal</TableHead>
                                    <TableHead className="text-center">Fisik ada</TableHead>
                                    <TableHead>Kondisi</TableHead>
                                    <TableHead>Petugas</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {opnames?.length ? opnames.map((o) => (
                                    <TableRow key={o.id}>
                                        <TableCell>{o.aset ? `${o.aset.nomor} — ${o.aset.nama}` : '-'}</TableCell>
                                        <TableCell>{o.tanggal}</TableCell>
                                        <TableCell className="text-center">{o.fisik_ada ? 'Ya' : 'Tidak'}</TableCell>
                                        <TableCell>{o.kondisi}</TableCell>
                                        <TableCell>{o.petugas ?? '-'}</TableCell>
                                    </TableRow>
                                )) : (
                                    <TableRow>
                                        <TableCell colSpan={5} className="text-center text-muted-foreground">
                                            Belum ada opname tercatat.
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
