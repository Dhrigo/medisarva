import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { Head, router, usePage } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';
import type { FormDataConvertible } from '@inertiajs/core';
import { useState } from 'react';

interface ObatItem {
    [kunci: string]: FormDataConvertible;
    name: string;
    dosis: string;
    rute: string;
    frekuensi?: string;
    berlanjut?: boolean;
}

interface Rekonsiliasi {
    id: number;
    titik: string;
    daftar: ObatItem[];
    pendaftaran?: {
        nomor_register: string;
        pasien?: { nama: string; no_rm: string } | null;
    } | null;
}

interface PageProps {
    baris: { data: Rekonsiliasi[]; total: number };
    terpilih: Rekonsiliasi[];
    titik: { value: string; label: string }[];
    pendaftarans: { id: number; nomor_register: string; pasien?: { nama: string; no_rm: string } | null }[];
    flash?: { success?: string; error?: string };
}

const kosong: ObatItem = { name: '', dosis: '', rute: 'oral' };

function Index() {
    const { baris, terpilih, titik, pendaftarans, flash } = usePage().props as unknown as PageProps;

    const [pilihan, setPilihan] = useState('');
    const [titikPilih, setTitikPilih] = useState('admisi');
    const [daftar, setDaftar] = useState<ObatItem[]>([{ ...kosong }]);
    const [catatan, setCatatan] = useState('');

    const ubahBaris = (i: number, kunci: keyof ObatItem, v: string | boolean) => {
        setDaftar(daftar.map((b, idx) => (idx === i ? { ...b, [kunci]: v } : b)));
    };

    const simpan = () => {
        router.post(
            '/rawat-inap/rekonsiliasi',
            { pendaftaran_id: pilihan, titik: titikPilih, daftar: daftar.filter((b) => b.name !== ''), catatan },
            { preserveScroll: true },
        );
    };

    const titikLabel = (v: string) => titik.find((t) => t.value === v)?.label ?? v;

    return (
        <div className="space-y-4 p-4">
            <Head title="Rekonsiliasi Obat" />

            {flash?.success && <div className="rounded-md border border-green-200 bg-green-50 p-2 text-sm">{flash.success}</div>}
            {flash?.error && <div className="rounded-md border border-red-200 bg-red-50 p-2 text-sm">{flash.error}</div>}

            <Card>
                <CardHeader>
                    <CardTitle>Tiga titik wajib sebelum discharge final</CardTitle>
                </CardHeader>
                <CardContent className="space-y-3">
                    <div className="grid grid-cols-2 gap-3 md:grid-cols-3">
                        <Label>
                            Kunjungan
                            <Select value={pilihan} onValueChange={setPilihan}>
                                <SelectTrigger>
                                    <SelectValue placeholder="Pilih kunjungan" />
                                </SelectTrigger>
                                <SelectContent>
                                    {pendaftarans.map((p) => (
                                        <SelectItem key={p.id} value={String(p.id)}>
                                            {p.nomor_register} — {p.pasien?.nama}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </Label>

                        <Label>
                            Titik
                            <Select value={titikPilih} onValueChange={setTitikPilih}>
                                <SelectTrigger>
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    {titik.map((t) => (
                                        <SelectItem key={t.value} value={t.value}>{t.label}</SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </Label>

                        <Label>
                            Catatan
                            <Input value={catatan} onChange={(e) => setCatatan(e.target.value)} />
                        </Label>
                    </div>

                    <div className="space-y-2">
                        {daftar.map((b, i) => (
                            <div key={i} className="grid grid-cols-3 gap-2 md:grid-cols-4">
                                <Input placeholder="Nama obat" value={b.name} onChange={(e) => ubahBaris(i, 'name', e.target.value)} />
                                <Input placeholder="Dosis" value={b.dosis} onChange={(e) => ubahBaris(i, 'dosis', e.target.value)} />
                                <Input placeholder="Rute" value={b.rute} onChange={(e) => ubahBaris(i, 'rute', e.target.value)} />
                                <div className="flex gap-1">
                                    <Button variant="outline" onClick={() => setDaftar([...daftar, { ...kosong }])}>+ Baris</Button>
                                    {daftar.length > 1 && (
                                        <Button variant="ghost" onClick={() => setDaftar(daftar.filter((_, idx) => idx !== i))}>Hapus</Button>
                                    )}
                                </div>
                            </div>
                        ))}
                    </div>

                    <Button onClick={simpan} disabled={pilihan === ''}>Simpan titik</Button>
                </CardContent>
            </Card>

            {terpilih.length > 0 && (
                <Card>
                    <CardHeader>
                        <CardTitle>Status titik kunjungan terpilih</CardTitle>
                    </CardHeader>
                    <CardContent className="flex gap-2">
                        {['admisi', 'discharge', 'transfer'].map((t) => (
                            <Badge key={t} variant={terpilih.some((r) => r.titik === t) ? 'default' : 'outline'}>
                                {titikLabel(t)}
                            </Badge>
                        ))}
                    </CardContent>
                </Card>
            )}

            <Card>
                <CardHeader>
                    <CardTitle>Riwayat rekonsiliasi</CardTitle>
                </CardHeader>
                <CardContent>
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Kunjungan</TableHead>
                                <TableHead>Pasien</TableHead>
                                <TableHead>Titik</TableHead>
                                <TableHead>Jumlah obat</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {baris.data.map((r) => (
                                <TableRow key={r.id}>
                                    <TableCell>{r.pendaftaran?.nomor_register}</TableCell>
                                    <TableCell>{r.pendaftaran?.pasien?.nama}</TableCell>
                                    <TableCell><Badge variant="outline">{titikLabel(r.titik)}</Badge></TableCell>
                                    <TableCell>{r.daftar.length}</TableCell>
                                </TableRow>
                            ))}
                            {baris.data.length === 0 && (
                                <TableRow>
                                    <TableCell colSpan={4} className="text-muted-foreground text-center">Belum ada rekonsiliasi.</TableCell>
                                </TableRow>
                            )}
                        </TableBody>
                    </Table>
                </CardContent>
            </Card>
        </div>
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