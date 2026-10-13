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

interface Surat {
    id: number;
    nomor: string;
    jenis: string;
    tanggal: string;
    detail: Record<string, string>;
    pendaftaran?: {
        nomor_register: string;
        pasien?: { nama: string; no_rm: string } | null;
    } | null;
}

interface PageProps {
    surats: { data: Surat[]; total: number };
    jenis: { value: string; label: string }[];
    pendaftarans: { id: number; nomor_register: string; pasien?: { nama: string; no_rm: string } | null }[];
    flash?: { success?: string; error?: string };
}

function Index() {
    const { surats, jenis, pendaftarans, flash } = usePage().props as unknown as PageProps;

    const [form, setForm] = useState({ pendaftaran_id: '', jenis: 'sakit', mulai: '', jumlah_hari: '1', diagnosis: '', kesimpulan: '', tujuan: '' });

    const nomorLabel = (nilai: string) => jenis.find((j) => j.value === nilai)?.label ?? nilai;

    const terbitkan = () => {
        router.post('/surat', form, { preserveScroll: true });
    };

    return (
        <div className="space-y-4 p-4">
            <Head title="Surat Medis" />

            {flash?.success && <div className="rounded-md border border-green-200 bg-green-50 p-2 text-sm">{flash.success}</div>}
            {flash?.error && <div className="rounded-md border border-red-200 bg-red-50 p-2 text-sm">{flash.error}</div>}

            <Card>
                <CardHeader>
                    <CardTitle>Terbitkan Surat</CardTitle>
                </CardHeader>
                <CardContent className="grid grid-cols-2 gap-3 md:grid-cols-3">
                    <Label className="col-span-2 md:col-span-1">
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
                        Jenis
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
                        Tanggal mulai (sakit)
                        <Input type="date" value={form.mulai} onChange={(e) => setForm({ ...form, mulai: e.target.value })} />
                    </Label>

                    <Label>
                        Jumlah hari (sakit)
                        <Input type="number" min="1" value={form.jumlah_hari} onChange={(e) => setForm({ ...form, jumlah_hari: e.target.value })} />
                    </Label>

                    <Label>
                        Diagnosis / kesimpulan
                        <Input value={form.diagnosis} onChange={(e) => setForm({ ...form, diagnosis: e.target.value })} placeholder="k diagnosis atau kesimpulan" />
                    </Label>

                    <Label>
                        Tujuan (transfer)
                        <Input value={form.tujuan} onChange={(e) => setForm({ ...form, tujuan: e.target.value })} />
                    </Label>

                    <div className="col-span-2 md:col-span-3">
                        <Button onClick={terbitkan}>Terbitkan</Button>
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>Daftar surat</CardTitle>
                </CardHeader>
                <CardContent>
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Nomor</TableHead>
                                <TableHead>Jenis</TableHead>
                                <TableHead>Kunjungan</TableHead>
                                <TableHead>Pasien</TableHead>
                                <TableHead>Tanggal</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {surats.data.map((s) => (
                                <TableRow key={s.id}>
                                    <TableCell className="font-mono">{s.nomor}</TableCell>
                                    <TableCell><Badge variant="outline">{nomorLabel(s.jenis)}</Badge></TableCell>
                                    <TableCell>{s.pendaftaran?.nomor_register}</TableCell>
                                    <TableCell>{s.pendaftaran?.pasien?.nama} ({s.pendaftaran?.pasien?.no_rm})</TableCell>
                                    <TableCell>{s.tanggal}</TableCell>
                                </TableRow>
                            ))}
                            {surats.data.length === 0 && (
                                <TableRow>
                                    <TableCell colSpan={5} className="text-muted-foreground text-center">Belum ada surat.</TableCell>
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