import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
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
import { ArrowRightLeft } from 'lucide-react';

interface Mutasi {
    id: number;
    pendaftaran_id: number | null;
    pasien_id: number | null;
    kamar_asal: string | null;
    kamar_tujuan: string;
    kelas_asal: string | null;
    kelas_tujuan: string | null;
    tanggal: string;
    alasan: string | null;
}

interface PageProps {
    daftar: { data: Mutasi[]; total: number };
    flash?: { success?: string; error?: string };
}

const awal = {
    pendaftaran_id: '',
    pasien_id: '',
    kamar_asal: '',
    kamar_tujuan: '',
    kelas_asal: '',
    kelas_tujuan: '',
    tanggal: new Date().toISOString().slice(0, 10),
    alasan: '',
};

function Index() {
    const { daftar, flash } = usePage().props as unknown as PageProps;
    const [buka, setBuka] = useState(false);
    const [form, setForm] = useState(awal);

    const ubah = (kunci: keyof typeof awal, nilai: string) => {
        setForm((f) => ({ ...f, [kunci]: nilai }));
    };

    const simpan = () => {
        if (form.kamar_tujuan.trim() === '' || form.tanggal === '') return;

        router.post(
            '/rawat-inap/mutasi',
            {
                pendaftaran_id: form.pendaftaran_id === '' ? null : Number(form.pendaftaran_id),
                pasien_id: form.pasien_id === '' ? null : Number(form.pasien_id),
                kamar_asal: form.kamar_asal === '' ? null : form.kamar_asal,
                kamar_tujuan: form.kamar_tujuan,
                kelas_asal: form.kelas_asal === '' ? null : form.kelas_asal,
                kelas_tujuan: form.kelas_tujuan === '' ? null : form.kelas_tujuan,
                tanggal: form.tanggal,
                alasan: form.alasan === '' ? null : form.alasan,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setBuka(false);
                    setForm(awal);
                },
            },
        );
    };

    return (
        <div className="space-y-4 p-4">
            <Head title="Mutasi Ruang" />

            <div>
                <h1 className="flex items-center gap-2 text-2xl font-semibold">
                    <ArrowRightLeft className="h-6 w-6" />
                    Mutasi Ruang
                </h1>
                <p className="text-sm text-muted-foreground">
                    {daftar.total} catatan perpindahan. Kamar asal dan tujuan tidak boleh sama persis.
                </p>
            </div>

            {flash?.success && (
                <div className="rounded-md border border-green-200 bg-green-50 p-2 text-sm">{flash.success}</div>
            )}
            {flash?.error && (
                <div className="rounded-md border border-red-200 bg-red-50 p-2 text-sm">{flash.error}</div>
            )}

            <Card>
                <CardHeader className="flex flex-row items-center justify-between">
                    <CardTitle>Riwayat mutasi</CardTitle>
                    <Button size="sm" onClick={() => setBuka(true)}>
                        Catat mutasi
                    </Button>
                </CardHeader>
                <CardContent>
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Asal</TableHead>
                                <TableHead>Tujuan</TableHead>
                                <TableHead>Kelas</TableHead>
                                <TableHead>Tanggal</TableHead>
                                <TableHead>Alasan</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {daftar.data.map((m) => (
                                <TableRow key={m.id}>
                                    <TableCell>{m.kamar_asal ?? '—'}</TableCell>
                                    <TableCell className="font-medium">{m.kamar_tujuan}</TableCell>
                                    <TableCell>
                                        {m.kelas_asal ?? '—'} → {m.kelas_tujuan ?? '—'}
                                    </TableCell>
                                    <TableCell>{String(m.tanggal).slice(0, 10)}</TableCell>
                                    <TableCell>{m.alasan ?? '—'}</TableCell>
                                </TableRow>
                            ))}
                            {daftar.data.length === 0 && (
                                <TableRow>
                                    <TableCell colSpan={5} className="text-center text-muted-foreground">
                                        Belum ada mutasi.
                                    </TableCell>
                                </TableRow>
                            )}
                        </TableBody>
                    </Table>
                </CardContent>
            </Card>

            <Dialog open={buka} onOpenChange={(v) => !v && setBuka(false)}>
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>Catat mutasi ruang</DialogTitle>
                    </DialogHeader>

                    <div className="grid grid-cols-2 gap-3">
                        <div>
                            <Label>Kamar asal</Label>
                            <Input value={form.kamar_asal} onChange={(e) => ubah('kamar_asal', e.target.value)} placeholder="A-101" />
                        </div>
                        <div>
                            <Label>Kamar tujuan</Label>
                            <Input value={form.kamar_tujuan} onChange={(e) => ubah('kamar_tujuan', e.target.value)} placeholder="A-201" />
                        </div>
                        <div>
                            <Label>Kelas asal</Label>
                            <Input value={form.kelas_asal} onChange={(e) => ubah('kelas_asal', e.target.value)} placeholder="2" />
                        </div>
                        <div>
                            <Label>Kelas tujuan</Label>
                            <Input value={form.kelas_tujuan} onChange={(e) => ubah('kelas_tujuan', e.target.value)} placeholder="1" />
                        </div>
                        <div>
                            <Label>Tanggal</Label>
                            <Input type="date" value={form.tanggal} onChange={(e) => ubah('tanggal', e.target.value)} />
                        </div>
                        <div>
                            <Label>Alasan</Label>
                            <Input value={form.alasan} onChange={(e) => ubah('alasan', e.target.value)} placeholder="Naik kelas" />
                        </div>
                    </div>

                    <DialogFooter>
                        <Button variant="outline" onClick={() => setBuka(false)}>
                            Batal
                        </Button>
                        <Button onClick={simpan} disabled={form.kamar_tujuan.trim() === '' || form.tanggal === ''}>
                            Simpan
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </div>
    );
}

export default function BungkusIndex(props: Record<string, unknown>): React.JSX.Element {
    const isi = Index();
    return (
        <AppLayout>
            <div className="flex h-full min-0 flex-1 flex-col gap-4 p-4">{isi}</div>
        </AppLayout>
    );
}
