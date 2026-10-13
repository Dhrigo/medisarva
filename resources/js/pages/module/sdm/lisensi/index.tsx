import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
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

interface Lisensi {
    id: number;
    jenis: string;
    nomor: string;
    penerbit: string | null;
    mulai: string | null;
    berakhir: string | null;
    dokter?: { nama: string; kode: string | null } | null;
}

interface Peringatan {
    id: number;
    jenis: string;
    nomor: string;
    berakhir: string | null;
    dokter: string | null;
}

interface PageProps {
    lisensis: { data: Lisensi[] };
    berakhirDalam: Peringatan[];
    dokters: { id: number; nama: string; kode: string | null }[];
    flash?: { success?: string; error?: string };
}

const LABEL: Record<string, string> = {
    str: 'STR',
    sip: 'SIP',
    sp: 'SP',
    sik: 'SIK',
};

function Index() {
    const { lisensis, berakhirDalam, dokters, flash } = usePage().props as unknown as PageProps;

    const [form, setForm] = useState({
        dokter_id: '',
        jenis: 'str',
        nomor: '',
        penerbit: '',
        mulai: '',
        berakhir: '',
        catatan: '',
    });

    const simpan = () => router.post('/sdm/lisensi', form, { preserveScroll: true });

    const aktif = (judulBerakhir: string | null) =>
        judulBerakhir === null || new Date(judulBerakhir) >= new Date(today());

    function today(): string {
        return new Date().toISOString().slice(0, 10);
    }

    return (
        <div className="space-y-4 p-4">
            <Head title="Lisensi Tenaga Medis" />

            {flash?.success && <div className="rounded-md border border-green-200 bg-green-50 p-2 text-sm">{flash.success}</div>}
            {flash?.error && <div className="rounded-md border border-red-200 bg-red-50 p-2 text-sm">{flash.error}</div>}

            {berakhirDalam.length > 0 && (
                <div className="rounded-md border border-amber-200 bg-amber-50 p-3 text-sm">
                    <p className="font-semibold">Peringatan: lisensi berakhir 30 hari ke depan</p>
                    <ul className="mt-1 list-disc pl-5">
                        {berakhirDalam.map((p) => (
                            <li key={p.id}>{LABEL[p.jenis] ?? p.jenis} {p.nomor} — {p.dokter} (habis {p.berakhir})</li>
                        ))}
                    </ul>
                </div>
            )}

            <Card>
                <CardHeader><CardTitle>Catat lisensi</CardTitle></CardHeader>
                <CardContent className="grid grid-cols-2 gap-3 md:grid-cols-4">
                    <Label>
                        Dokter
                        <select
                            className="mt-0.5 h-9 w-full rounded-md border bg-background px-2 text-sm"
                            value={form.dokter_id}
                            onChange={(e) => setForm({ ...form, dokter_id: e.target.value })}
                        >
                            <option value="">Pilih dokter</option>
                            {dokters.map((d) => (
                                <option key={d.id} value={d.id}>{d.nama}</option>
                            ))}
                        </select>
                    </Label>

                    <Label>
                        Jenis
                        <select
                            className="mt-0.5 h-9 w-full rounded-md border bg-background px-2 text-sm"
                            value={form.jenis}
                            onChange={(e) => setForm({ ...form, jenis: e.target.value })}
                        >
                            <option value="str">STR</option>
                            <option value="sip">SIP</option>
                            <option value="sp">SP</option>
                            <option value="sik">SIK</option>
                        </select>
                    </Label>

                    <Label>
                        Nomor
                        <Input value={form.nomor} onChange={(e) => setForm({ ...form, nomor: e.target.value })} />
                    </Label>

                    <Label>
                        Penerbit
                        <Input value={form.penerbit} onChange={(e) => setForm({ ...form, penerbit: e.target.value })} />
                    </Label>

                    <Label>
                        Berlaku mulai
                        <Input type="date" value={form.mulai} onChange={(e) => setForm({ ...form, mulai: e.target.value })} />
                    </Label>

                    <Label>
                        Berakhir
                        <Input type="date" value={form.berakhir} onChange={(e) => setForm({ ...form, berakhir: e.target.value })} />
                    </Label>

                    <Label className="col-span-2 md:col-span-1">
                        Catatan
                        <Input value={form.catatan} onChange={(e) => setForm({ ...form, catatan: e.target.value })} />
                    </Label>

                    <div className="col-span-2 md:col-span-4">
                        <Button onClick={simpan} disabled={form.dokter_id === '' || form.nomor === ''}>Simpan</Button>
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader><CardTitle>Daftar lisensi</CardTitle></CardHeader>
                <CardContent>
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Dokter</TableHead>
                                <TableHead>Jenis</TableHead>
                                <TableHead>Nomor</TableHead>
                                <TableHead>Berlaku</TableHead>
                                <TableHead>Status</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {lisensis.data.map((l) => (
                                <TableRow key={l.id}>
                                    <TableCell>{l.dokter?.nama}</TableCell>
                                    <TableCell><Badge variant="outline">{LABEL[l.jenis] ?? l.jenis}</Badge></TableCell>
                                    <TableCell className="font-mono">{l.nomor}</TableCell>
                                    <TableCell>{l.mulai ?? '-'} s/d {l.berakhir ?? '—'}</TableCell>
                                    <TableCell>
                                        <Badge variant={aktif(l.berakhir) ? 'default' : 'destructive'}>
                                            {aktif(l.berakhir) ? 'aktif' : 'kedaluwarsa'}
                                        </Badge>
                                    </TableCell>
                                </TableRow>
                            ))}
                            {lisensis.data.length === 0 && (
                                <TableRow>
                                    <TableCell colSpan={5} className="text-muted-foreground text-center">Belum ada lisensi.</TableCell>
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