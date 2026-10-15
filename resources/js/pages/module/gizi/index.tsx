import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, router, usePage } from '@inertiajs/react';
import { useState } from 'react';

type PageProps = {
    menus?: { id: number; nama: string; hari: string; jenis: string; harga: number }[];
    daftar?: {
        data: {
            id: number;
            pasien: string | null;
            tanggal: string;
            menu?: { nama: string; hari: string } | null;
            label: string | null;
            jumlah: number;
        }[];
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

    const [bukaForm, setBukaForm] = useState(false);
    const [pasien, setPasien] = useState('');
    const [menuId, setMenuId] = useState('');
    const [jumlah, setJumlah] = useState('1');
    const [tanggal, setTanggal] = useState(new Date().toISOString().slice(0, 10));
    const [label, setLabel] = useState('');

    const pesan = () => {
        router.post(
            '/gizi',
            {
                pasien: pasien.trim() || null,
                menu_id: menuId ? Number(menuId) : null,
                jumlah: Number(jumlah) || 1,
                tanggal,
                label: label.trim() || null,
            },
            {
                onSuccess: () => {
                    setBukaForm(false);
                    setPasien('');
                    setLabel('');
                    setJumlah('1');
                },
            },
        );
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Gizi Pasien" />
            <div className="min-0 flex h-full flex-1 flex-col gap-4 p-4">
                <Card>
                    <CardHeader>
                        <CardTitle>Menu Makanan Klinik</CardTitle>
                        <CardDescription>Master menu per hari (senin-minggu) — dipakai ketika pasien dipesan makanan.</CardDescription>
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
                        <div className="mb-3">
                            <Button size="sm" variant="outline" onClick={() => setBukaForm(!bukaForm)}>
                                {bukaForm ? 'Tutup Form' : 'Tambah Pesanan'}
                            </Button>
                        </div>
                        {bukaForm && (
                            <div className="mb-4 flex flex-wrap items-end gap-2 rounded-md border p-3">
                                <div className="flex flex-col gap-1">
                                    <Label htmlFor="pesan-pasien">Pasien</Label>
                                    <Input id="pesan-pasien" value={pasien} onChange={(e) => setPasien(e.target.value)} className="w-48" />
                                </div>
                                <div className="flex flex-col gap-1">
                                    <Label htmlFor="pesan-menu">Menu</Label>
                                    <select
                                        id="pesan-menu"
                                        value={menuId}
                                        onChange={(e) => setMenuId(e.target.value)}
                                        className="h-9 rounded-md border border-input bg-background px-2 text-sm"
                                    >
                                        <option value="">Tanpa menu</option>
                                        {(menus ?? []).map((m) => (
                                            <option key={m.id} value={m.id}>
                                                {m.hari} · {m.nama}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                                <div className="flex flex-col gap-1">
                                    <Label htmlFor="pesan-jumlah">Jumlah</Label>
                                    <Input id="pesan-jumlah" value={jumlah} onChange={(e) => setJumlah(e.target.value)} className="w-24" />
                                </div>
                                <div className="flex flex-col gap-1">
                                    <Label htmlFor="pesan-tanggal">Tanggal</Label>
                                    <Input id="pesan-tanggal" type="date" value={tanggal} onChange={(e) => setTanggal(e.target.value)} />
                                </div>
                                <div className="flex flex-col gap-1">
                                    <Label htmlFor="pesan-label">Label</Label>
                                    <Input id="pesan-label" value={label} onChange={(e) => setLabel(e.target.value)} className="w-40" />
                                </div>
                                <Button onClick={pesan}>Pesan</Button>
                            </div>
                        )}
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
                                {baris.length ? (
                                    baris.map((p) => (
                                        <TableRow key={p.id}>
                                            <TableCell>{p.pasien ?? '-'}</TableCell>
                                            <TableCell>{p.menu?.nama ?? '-'}</TableCell>
                                            <TableCell>{p.label ?? '-'}</TableCell>
                                            <TableCell className="text-center">{p.jumlah}</TableCell>
                                            <TableCell>{p.tanggal}</TableCell>
                                        </TableRow>
                                    ))
                                ) : (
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
