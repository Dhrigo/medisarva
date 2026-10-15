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
    daftar?: {
        data: {
            id: number;
            nomor: string;
            nama: string;
            kategori: string;
            harga_beli: number;
            umur_tahun: number | null;
            dipakai: boolean;
            lokasi?: string | null;
            kondisi?: string | null;
        }[];
        links?: { url: string | null; label: string; active: boolean }[];
    };
    asetsPindah?: { id: number; lokasi_baru: string; tanggal: string; aset?: { nomor: string; nama: string } }[];
    opnames?: { id: number; tanggal: string; fisik_ada: boolean; kondisi: string; petugas?: string | null; aset?: { nomor: string; nama: string } }[];
    flash?: { success?: string; error?: string };
} & Record<string, unknown>;

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Aset', href: '/aset' },
    { title: 'Inventaris', href: '/aset' },
];

const KONDISI = ['baik', 'rusak_ringan', 'rusak_berat', 'hilang'];

export default function Page() {
    const { daftar, asetsPindah, opnames, flash } = usePage<PageProps>().props;
    const baris = daftar?.data ?? [];

    const [bukaForm, setBukaForm] = useState(false);
    const [nomor, setNomor] = useState('');
    const [nama, setNama] = useState('');
    const [kategori, setKategori] = useState('');
    const [harga, setHarga] = useState('0');
    const [lokasi, setLokasi] = useState('');
    const [kondisi, setKondisi] = useState('baik');

    const [pindahAset, setPindahAset] = useState('');
    const [lokasiBaru, setLokasiBaru] = useState('');

    const [opnameAset, setOpnameAset] = useState('');
    const [fisikAda, setFisikAda] = useState(true);
    const [opnameKondisi, setOpnameKondisi] = useState('baik');
    const [petugas, setPetugas] = useState('');

    const segarkan = { preserveState: true, onFinish: () => router.visit('/aset', { preserveState: true }) };

    const simpan = () => {
        if (!nomor.trim() || !nama.trim() || !kategori.trim()) return;
        router.post(
            '/aset',
            {
                nomor: nomor.trim(),
                nama: nama.trim(),
                kategori: kategori.trim(),
                harga_beli: Number(harga) || 0,
                lokasi: lokasi.trim() || null,
                kondisi,
            },
            segarkan,
        );
    };

    const pindah = () => {
        if (!pindahAset || !lokasiBaru.trim()) return;
        router.post(`/aset/${pindahAset}/pindah`, { lokasi_baru: lokasiBaru.trim() }, segarkan);
    };

    const opname = () => {
        if (!opnameAset) return;
        router.post(
            `/aset/${opnameAset}/opname`,
            {
                fisik_ada: fisikAda,
                kondisi: opnameKondisi,
                petugas: petugas.trim() || null,
            },
            segarkan,
        );
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Aset Klinik" />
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
                        <CardTitle>Aset Klinik (Inventaris)</CardTitle>
                        <CardDescription>
                            Daftar aset dengan depresiasi sederhana (5%/tahun, maks 20 tahun) beserta riwayat pindah lokasi
                            {asetsPindah?.length ? ` — ${asetsPindah.length} terakhir` : ''}.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <div className="mb-3">
                            <Button size="sm" variant="outline" onClick={() => setBukaForm(!bukaForm)}>
                                {bukaForm ? 'Tutup Form' : 'Tambah Aset'}
                            </Button>
                        </div>
                        {bukaForm && (
                            <div className="mb-4 flex flex-wrap items-end gap-2 rounded-md border p-3">
                                <div className="flex flex-col gap-1">
                                    <Label htmlFor="aset-nomor">Nomor</Label>
                                    <Input id="aset-nomor" value={nomor} onChange={(e) => setNomor(e.target.value)} className="w-36" />
                                </div>
                                <div className="flex flex-col gap-1">
                                    <Label htmlFor="aset-nama">Nama</Label>
                                    <Input id="aset-nama" value={nama} onChange={(e) => setNama(e.target.value)} className="w-48" />
                                </div>
                                <div className="flex flex-col gap-1">
                                    <Label htmlFor="aset-kategori">Kategori</Label>
                                    <Input id="aset-kategori" value={kategori} onChange={(e) => setKategori(e.target.value)} className="w-36" />
                                </div>
                                <div className="flex flex-col gap-1">
                                    <Label htmlFor="aset-harga">Harga beli</Label>
                                    <Input id="aset-harga" value={harga} onChange={(e) => setHarga(e.target.value)} className="w-32" />
                                </div>
                                <div className="flex flex-col gap-1">
                                    <Label htmlFor="aset-lokasi">Lokasi</Label>
                                    <Input id="aset-lokasi" value={lokasi} onChange={(e) => setLokasi(e.target.value)} className="w-40" />
                                </div>
                                <div className="flex flex-col gap-1">
                                    <Label htmlFor="aset-kondisi">Kondisi</Label>
                                    <select
                                        id="aset-kondisi"
                                        value={kondisi}
                                        onChange={(e) => setKondisi(e.target.value)}
                                        className="h-9 rounded-md border border-input bg-background px-2 text-sm"
                                    >
                                        {KONDISI.map((k) => (
                                            <option key={k} value={k}>
                                                {k}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                                <Button onClick={simpan}>Simpan</Button>
                            </div>
                        )}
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
                                {baris.length ? (
                                    baris.map((a) => (
                                        <TableRow key={a.id}>
                                            <TableCell>{a.nomor}</TableCell>
                                            <TableCell>{a.nama}</TableCell>
                                            <TableCell>{a.kategori}</TableCell>
                                            <TableCell>{a.lokasi ?? '-'}</TableCell>
                                            <TableCell>{a.kondisi ?? 'baik'}</TableCell>
                                            <TableCell className="text-right">{Number(a.harga_beli).toLocaleString('id-ID')}</TableCell>
                                            <TableCell className="text-center">{a.umur_tahun ?? '-'}</TableCell>
                                        </TableRow>
                                    ))
                                ) : (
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
                        <CardTitle>Pindah Lokasi</CardTitle>
                        <CardDescription>Lokasi terkini aset ikut diperbarui otomatis.</CardDescription>
                    </CardHeader>
                    <CardContent className="flex flex-wrap items-end gap-2">
                        <div className="flex flex-col gap-1">
                            <Label htmlFor="pindah-aset">Aset</Label>
                            <select
                                id="pindah-aset"
                                value={pindahAset}
                                onChange={(e) => setPindahAset(e.target.value)}
                                className="h-9 rounded-md border border-input bg-background px-2 text-sm"
                            >
                                <option value="">Pilih aset</option>
                                {baris.map((a) => (
                                    <option key={a.id} value={a.id}>
                                        {a.nomor} — {a.nama}
                                    </option>
                                ))}
                            </select>
                        </div>
                        <div className="flex flex-col gap-1">
                            <Label htmlFor="pindah-lokasi">Lokasi baru</Label>
                            <Input id="pindah-lokasi" value={lokasiBaru} onChange={(e) => setLokasiBaru(e.target.value)} className="w-48" />
                        </div>
                        <Button disabled={!pindahAset} onClick={pindah}>
                            Pindahkan
                        </Button>
                    </CardContent>
                </Card>
                <Card>
                    <CardHeader>
                        <CardTitle>Opname Fisik</CardTitle>
                        <CardDescription>Kondisi aset diselaraskan otomatis; fisik tak ada menjadi hilang.</CardDescription>
                    </CardHeader>
                    <CardContent className="flex flex-wrap items-end gap-2">
                        <div className="flex flex-col gap-1">
                            <Label htmlFor="opname-aset">Aset</Label>
                            <select
                                id="opname-aset"
                                value={opnameAset}
                                onChange={(e) => setOpnameAset(e.target.value)}
                                className="h-9 rounded-md border border-input bg-background px-2 text-sm"
                            >
                                <option value="">Pilih aset</option>
                                {baris.map((a) => (
                                    <option key={a.id} value={a.id}>
                                        {a.nomor} — {a.nama}
                                    </option>
                                ))}
                            </select>
                        </div>
                        <label className="flex items-center gap-1 text-sm">
                            <input type="checkbox" checked={fisikAda} onChange={(e) => setFisikAda(e.target.checked)} />
                            Fisik ada
                        </label>
                        <div className="flex flex-col gap-1">
                            <Label htmlFor="opname-kondisi">Kondisi</Label>
                            <select
                                id="opname-kondisi"
                                value={opnameKondisi}
                                onChange={(e) => setOpnameKondisi(e.target.value)}
                                className="h-9 rounded-md border border-input bg-background px-2 text-sm"
                            >
                                {KONDISI.map((k) => (
                                    <option key={k} value={k}>
                                        {k}
                                    </option>
                                ))}
                            </select>
                        </div>
                        <div className="flex flex-col gap-1">
                            <Label htmlFor="opname-petugas">Petugas</Label>
                            <Input id="opname-petugas" value={petugas} onChange={(e) => setPetugas(e.target.value)} className="w-40" />
                        </div>
                        <Button disabled={!opnameAset} onClick={opname}>
                            Catat Opname
                        </Button>
                    </CardContent>
                </Card>
                <Card>
                    <CardHeader>
                        <CardTitle>Opname Fisik Terakhir</CardTitle>
                        <CardDescription>Hasil pencocokan fisik aset{opnames?.length ? ` — ${opnames.length} terakhir` : ''}.</CardDescription>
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
                                {opnames?.length ? (
                                    opnames.map((o) => (
                                        <TableRow key={o.id}>
                                            <TableCell>{o.aset ? `${o.aset.nomor} — ${o.aset.nama}` : '-'}</TableCell>
                                            <TableCell>{o.tanggal}</TableCell>
                                            <TableCell className="text-center">{o.fisik_ada ? 'Ya' : 'Tidak'}</TableCell>
                                            <TableCell>{o.kondisi}</TableCell>
                                            <TableCell>{o.petugas ?? '-'}</TableCell>
                                        </TableRow>
                                    ))
                                ) : (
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
