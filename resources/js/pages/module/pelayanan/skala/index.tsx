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
import { useState } from 'react';

interface Penilaian {
    id: number;
    jenis_skala: string;
    skor: number | null;
    kesimpulan: string | null;
    pendaftaran?: {
        nomor_register: string;
        pasien?: { nama: string; no_rm: string } | null;
    } | null;
}

interface PageProps {
    penilaians: { data: Penilaian[]; total: number };
    jenis: { value: string; label: string }[];
    pendaftarans: { id: number; nomor_register: string; pasien?: { nama: string; no_rm: string } | null }[];
    flash?: { success?: string; error?: string };
}

/* Komponen Morse: riwayat_jatuh 0/1(25), diagnosis 0/1(15), alat_bantu 0/1(15),
   heparin 0/1(20), gaya_berjalan 0/1/2(0/10/20), kesadaran 0/1(0/15). Skor
   DITULIS SERVER; input di sini hanya pilihan nilai komponen. */
const MORSE = 'riwayat_jatuh,diagnosis,alat_bantu,heparin,gaya_berjalan,kesadaran';

function Index() {
    const { penilaians, jenis, pendaftarans, flash } = usePage().props as unknown as PageProps;

    const [form, setForm] = useState({ pendaftaran_id: '', jenis: 'MORSE' });
    const [komponen, setKomponen] = useState<Record<string, string>>({});
    const [kesimpulan, setKesimpulan] = useState('');

    const labelKomponen = (kw: string) => kw.replaceAll('_', ' ');

    const simpan = () => {
        const nilai: Record<string, number> = {};

        Object.entries(komponen).forEach(([k, v]) => {
            const angka = Number(v);

            if (Number.isInteger(angka)) {
                nilai[k] = angka;
            }
        });

        router.post('/skala', { pendaftaran_id: form.pendaftaran_id, jenis: form.jenis, komponen: nilai, kesimpulan }, { preserveScroll: true });
    };

    return (
        <div className="space-y-4 p-4">
            <Head title="Skala Penilaian" />

            {flash?.success && <div className="rounded-md border border-green-200 bg-green-50 p-2 text-sm">{flash.success}</div>}
            {flash?.error && <div className="rounded-md border border-red-200 bg-red-50 p-2 text-sm">{flash.error}</div>}

            <Card>
                <CardHeader>
                    <CardTitle>Catat penilaian</CardTitle>
                </CardHeader>
                <CardContent className="space-y-3">
                    <div className="grid grid-cols-2 gap-3 md:grid-cols-3">
                        <Label>
                            Kunjungan
                            <Select value={form.pendaftaran_id} onValueChange={(v) => setForm({ ...form, pendaftaran_id: v })}>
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
                            Jenis skala
                            <Select value={form.jenis} onValueChange={(v) => setForm({ ...form, jenis: v })}>
                                <SelectTrigger>
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    {jenis.map((j) => (
                                        <SelectItem key={j.value} value={j.value}>
                                            {j.label}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </Label>

                        <Label>
                            Kesimpulan
                            <Input value={kesimpulan} onChange={(e) => setKesimpulan(e.target.value)} />
                        </Label>
                    </div>

                    {form.jenis === 'MORSE' && (
                        <div className="grid grid-cols-2 gap-3 md:grid-cols-3">
                            {MORSE.split(',').map((k) => (
                                <Label key={k}>
                                    {labelKomponen(k)}
                                    <Select value={komponen[k] ?? ''} onValueChange={(v) => setKomponen({ ...komponen, [k]: v })}>
                                        <SelectTrigger>
                                            <SelectValue placeholder="0" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {(k === 'gaya_berjalan' ? ['0', '1', '2'] : ['0', '1']).map((v) => (
                                                <SelectItem key={v} value={v}>{v}</SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </Label>
                            ))}
                        </div>
                    )}

                    <Button onClick={simpan} disabled={form.pendaftaran_id === ''}>Simpan penilaian</Button>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>Daftar penilaian</CardTitle>
                </CardHeader>
                <CardContent>
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Kunjungan</TableHead>
                                <TableHead>Pasien</TableHead>
                                <TableHead>Skala</TableHead>
                                <TableHead>Skor</TableHead>
                                <TableHead>Kesimpulan</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {penilaians.data.map((p) => (
                                <TableRow key={p.id}>
                                    <TableCell>{p.pendaftaran?.nomor_register}</TableCell>
                                    <TableCell>{p.pendaftaran?.pasien?.nama}</TableCell>
                                    <TableCell><Badge variant="outline">{p.jenis_skala}</Badge></TableCell>
                                    <TableCell className="font-semibold">{p.skor ?? '—'}</TableCell>
                                    <TableCell>{p.kesimpulan ?? '-'}</TableCell>
                                </TableRow>
                            ))}
                            {penilaians.data.length === 0 && (
                                <TableRow>
                                    <TableCell colSpan={5} className="text-muted-foreground text-center">Belum ada penilaian.</TableCell>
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