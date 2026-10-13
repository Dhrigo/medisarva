import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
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

interface Berkas {
    id: number;
    tahun: number;
    bulan: number;
    jenis_pelayanan: number;
    status: string;
    jumlah_sep: number;
    kelengkapan: { klaim_siap: number; klaim_belum_final: number } | null;
    dikirim_pada: string | null;
}

interface PageProps {
    berkas: { data: Berkas[] };
    flash?: { success?: string; error?: string };
}

function Index() {
    const { berkas, flash } = usePage().props as unknown as PageProps;

    const [form, setForm] = useState({ tahun: String(new Date().getFullYear()), bulan: '1', jenis_pelayanan: '1' });

    const himpun = () => router.post('/berkas-klaim/himpun', form, { preserveScroll: true });
    const tandai = (id: number, aksi: 'dikirim' | 'diterima') => router.post(`/berkas-klaim/${id}/${aksi}`, {}, { preserveScroll: true });

    const bulanLabel = (b: number) => ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'][(b - 1) % 12];
    const statusWarna = (s: string) => (s === 'terbuka' ? 'default' : s === 'dikirim' ? 'secondary' : 'outline');

    return (
        <div className="space-y-4 p-4">
            <Head title="Berkas Klaim JKN" />

            {flash?.success && <div className="rounded-md border border-green-200 bg-green-50 p-2 text-sm">{flash.success}</div>}
            {flash?.error && <div className="rounded-md border border-red-200 bg-red-50 p-2 text-sm">{flash.error}</div>}

            <Card>
                <CardHeader><CardTitle>Himpun berkas per periode</CardTitle></CardHeader>
                <CardContent className="grid grid-cols-3 gap-3 md:grid-cols-4">
                    <Label>
                        Tahun
                        <InputHooklessKerangka nilai={form.tahun} ubah={(v) => setForm({ ...form, tahun: v })} />
                    </Label>
                    <Label>
                        Bulan
                        <Select value={form.bulan} onValueChange={(v) => setForm({ ...form, bulan: v })}>
                            <SelectTrigger><SelectValue /></SelectTrigger>
                            <SelectContent>
                                {Array.from({ length: 12 }, (_, i) => (
                                    <SelectItem key={i + 1} value={String(i + 1)}>{bulanLabel(i + 1)}</SelectItem>
                                ))}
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
                    <div className="flex items-end"><Button onClick={himpun}>Himpun</Button></div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader><CardTitle>Daftar berkas</CardTitle></CardHeader>
                <CardContent>
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Periode</TableHead>
                                <TableHead>Jenis</TableHead>
                                <TableHead>SEP siap</TableHead>
                                <TableHead>Belum final</TableHead>
                                <TableHead>Status</TableHead>
                                <TableHead>Tindak</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {berkas.data.map((b) => (
                                <TableRow key={b.id}>
                                    <TableCell>{b.tahun} — {bulanLabel(b.bulan)}</TableCell>
                                    <TableCell>{b.jenis_pelayanan === 1 ? 'Inap' : 'Jalan'}</TableCell>
                                    <TableCell className="font-semibold">{b.jumlah_sep}</TableCell>
                                    <TableCell>{b.kelengkapan?.klaim_belum_final ?? '-'}</TableCell>
                                    <TableCell><Badge variant={statusWarna(b.status)}>{b.status}</Badge></TableCell>
                                    <TableCell>
                                        {b.status === 'terbuka' && b.jumlah_sep > 0 && (
                                            <Button variant="outline" onClick={() => tandai(b.id, 'dikirim')}>Kirim</Button>
                                        )}
                                        {b.status === 'dikirim' && (
                                            <Button variant="outline" onClick={() => tandai(b.id, 'diterima')}>Diterima</Button>
                                        )}
                                    </TableCell>
                                </TableRow>
                            ))}
                            {berkas.data.length === 0 && (
                                <TableRow>
                                    <TableCell colSpan={6} className="text-muted-foreground text-center">Belum ada berkas.</TableCell>
                                </TableRow>
                            )}
                        </TableBody>
                    </Table>
                </CardContent>
            </Card>
        </div>
    );
}

/* Komponen input tahun tanpa dependensi tambahan. */
function InputHooklessKerangka({ nilai, ubah }: { nilai: string; ubah: (v: string) => void }) {
    return (
        <input
            type="number"
            className="mt-0.5 h-9 w-full rounded-md border bg-background px-2 text-sm"
            value={nilai}
            onChange={(e) => ubah(e.target.value)}
        />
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