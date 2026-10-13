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

interface Grouping {
    id: number;
    inacbg: string;
    kelas_rawat: number;
    jenis_pelayanan: number;
    regional: string;
    tarif_inacbg: string;
    total_tagihan: string;
    sisa_pasien: string;
    status: string;
    pendaftaran?: { nomor_register: string; pasien?: { nama: string; no_rm: string } | null } | null;
    tagihan?: { nomor: string } | null;
}

interface TagihanTerpilih {
    id: number;
    nomor: string;
    total: string;
    pendaftarans?: { pasien?: { nama: string; no_rm: string } | null }[];
}

interface PageProps {
    groupings: { data: Grouping[] };
    tagihans: TagihanTerpilih[];
    flash?: { success?: string; error?: string };
}

const uang = (n: string | number) => new Intl.NumberFormat('id-ID').format(Number(n));

function Index() {
    const { groupings, tagihans, flash } = usePage().props as unknown as PageProps;

    const [form, setForm] = useState({ pembayaran_tagihan_id: '', inacbg: '', kelas_rawat: '1', jenis_pelayanan: '1', regional: '5' });

    const simpan = () => router.post('/inacbg/grouping', form, { preserveScroll: true });

    const kodeLabel = (): string => {
        const p = tagihans.find((t) => String(t.id) === form.pembayaran_tagihan_id);

        return p?.pendaftarans?.[0]?.pasien?.nama ?? '—';
    };

    return (
        <div className="space-y-4 p-4">
            <Head title="INA-CBG Grouping" />

            {flash?.success && <div className="rounded-md border border-green-200 bg-green-50 p-2 text-sm">{flash.success}</div>}
            {flash?.error && <div className="rounded-md border border-red-200 bg-red-50 p-2 text-sm">{flash.error}</div>}

            <Card>
                <CardHeader><CardTitle>Grouping tagihan terkunci</CardTitle></CardHeader>
                <CardContent className="grid grid-cols-2 gap-3 md:grid-cols-5">
                    <Label className="col-span-2 md:col-span-1">
                        Tagihan terkunci
                        <Select value={form.pembayaran_tagihan_id} onValueChange={(v) => setForm({ ...form, pembayaran_tagihan_id: v })}>
                            <SelectTrigger><SelectValue placeholder="Pilih tagihan" /></SelectTrigger>
                            <SelectContent>
                                {tagihans.map((t) => (
                                    <SelectItem key={t.id} value={String(t.id)}>
                                        {t.nomor} — {uang(t.total)} — {t.pendaftarans?.[0]?.pasien?.nama}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </Label>

                        <Label>
                            Kode CBG
                            <Input placeholder="mis. Q-01-01-0" value={form.inacbg} onChange={(e) => setForm({ ...form, inacbg: e.target.value.toUpperCase() })} />
                        </Label>

                        <Label>
                            Kelas
                            <Select value={form.kelas_rawat} onValueChange={(v) => setForm({ ...form, kelas_rawat: v })}>
                                <SelectTrigger><SelectValue /></SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="1">Kelas 1</SelectItem>
                                    <SelectItem value="2">Kelas 2</SelectItem>
                                    <SelectItem value="3">VIP</SelectItem>
                                </SelectContent>
                            </Select>
                        </Label>

                        <Label>
                            Jenis
                            <Select value={form.jenis_pelayanan} onValueChange={(v) => setForm({ ...form, jenis_pelayanan: v })}>
                                <SelectTrigger><SelectValue /></SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="1">Rawat inap</SelectItem>
                                    <SelectItem value="2">Rawat jalan</SelectItem>
                                </SelectContent>
                            </Select>
                        </Label>

                        <Label>
                            Regional
                            <Input value={form.regional} onChange={(e) => setForm({ ...form, regional: e.target.value })} />
                        </Label>

                        <div className="col-span-2 md:col-span-5 flex items-center gap-3">
                            <Button onClick={simpan} disabled={form.pembayaran_tagihan_id === '' || form.inacbg === ''}>Grouping</Button>
                            {form.pembayaran_tagihan_id !== '' && <span className="text-sm text-muted-foreground">Pasien: {kodeLabel()}</span>}
                        </div>
                    </CardContent>
                </Card>

            <Card>
                <CardHeader><CardTitle>Hasil grouping</CardTitle></CardHeader>
                <CardContent>
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Kode</TableHead>
                                <TableHead>Tagihan</TableHead>
                                <TableHead>Pasien</TableHead>
                                <TableHead>Tarif / pasien</TableHead>
                                <TableHead>Sisa pasien</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {groupings.data.map((g) => (
                                <TableRow key={g.id}>
                                    <TableCell>
                                        <Badge variant="outline">{g.inacbg}</Badge> kelas {g.kelas_rawat} jenis {g.jenis_pelayanan} ({g.regional})
                                    </TableCell>
                                    <TableCell className="font-mono">{g.tagihan?.nomor}</TableCell>
                                    <TableCell>{g.pendaftaran?.pasien?.nama}</TableCell>
                                    <TableCell>
                                        {uang(g.tarif_inacbg)} / {uang(g.total_tagihan)}
                                    </TableCell>
                                    <TableCell className="font-semibold">{uang(g.sisa_pasien)}</TableCell>
                                </TableRow>
                            ))}
                            {groupings.data.length === 0 && (
                                <TableRow>
                                    <TableCell colSpan={5} className="text-muted-foreground text-center">Belum ada grouping.</TableCell>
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