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
import { Receipt } from 'lucide-react';

interface Gabungan {
    id: number;
    pendaftaran_id: number;
    tanggal_masuk: string;
    tanggal_keluar: string | null;
    nama_ruang: string | null;
    kelas: string | null;
    total_akomodasi: number | string;
    total_visite: number | string;
    total_tindakan: number | string;
    total_obat: number | string;
    total: number | string;
    status: string;
}

interface PageProps {
    daftar: { data: Gabungan[]; total: number };
    flash?: { success?: string; error?: string };
}

const awal = {
    pendaftaran_id: '',
    pasien_id: '',
    tanggal_masuk: new Date().toISOString().slice(0, 10),
    tanggal_keluar: '',
    nama_ruang: '',
    kelas: '',
    total_visite: '',
    total_tindakan: '',
    total_obat: '',
};

function Index() {
    const { daftar, flash } = usePage().props as unknown as PageProps;
    const [buka, setBuka] = useState(false);
    const [form, setForm] = useState(awal);

    const ubah = (kunci: keyof typeof awal, nilai: string) => {
        setForm((f) => ({ ...f, [kunci]: nilai }));
    };

    const simpan = () => {
        if (form.pendaftaran_id === '' || form.tanggal_masuk === '') return;

        router.post(
            '/billing',
            {
                pendaftaran_id: Number(form.pendaftaran_id),
                pasien_id: form.pasien_id === '' ? null : Number(form.pasien_id),
                tanggal_masuk: form.tanggal_masuk,
                tanggal_keluar: form.tanggal_keluar === '' ? null : form.tanggal_keluar,
                nama_ruang: form.nama_ruang === '' ? null : form.nama_ruang,
                kelas: form.kelas === '' ? null : form.kelas,
                total_visite: form.total_visite === '' ? null : Number(form.total_visite),
                total_tindakan: form.total_tindakan === '' ? null : Number(form.total_tindakan),
                total_obat: form.total_obat === '' ? null : Number(form.total_obat),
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

    const kunci = (id: number) => {
        router.post(`/billing/${id}/kunci`, {}, { preserveScroll: true });
    };

    return (
        <div className="space-y-4 p-4">
            <Head title="Billing Rawat Inap" />

            <div>
                <h1 className="flex items-center gap-2 text-2xl font-semibold">
                    <Receipt className="h-6 w-6" />
                    Billing Rawat Inap
                </h1>
                <p className="text-sm text-muted-foreground">
                    {daftar.total} hasil gabungan. Akomodasi dihitung dari tarif kamar per hari; hasil terkunci tidak dapat berubah.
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
                    <CardTitle>Hasil gabungan</CardTitle>
                    <Button size="sm" onClick={() => setBuka(true)}>
                        Gabung billing
                    </Button>
                </CardHeader>
                <CardContent>
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Pendaftaran</TableHead>
                                <TableHead>Periode</TableHead>
                                <TableHead>Ruang</TableHead>
                                <TableHead>Akomodasi</TableHead>
                                <TableHead>Total</TableHead>
                                <TableHead>Status</TableHead>
                                <TableHead>Aksi</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {daftar.data.map((b) => (
                                <TableRow key={b.id}>
                                    <TableCell className="font-medium">{b.pendaftaran_id}</TableCell>
                                    <TableCell>
                                        {String(b.tanggal_masuk).slice(0, 10)} → {b.tanggal_keluar ? String(b.tanggal_keluar).slice(0, 10) : '—'}
                                    </TableCell>
                                    <TableCell>
                                        {b.nama_ruang ?? '—'} · {b.kelas ?? '—'}
                                    </TableCell>
                                    <TableCell>{b.total_akomodasi}</TableCell>
                                    <TableCell className="font-medium">{b.total}</TableCell>
                                    <TableCell>{b.status}</TableCell>
                                    <TableCell>
                                        {b.status !== 'terkunci' ? (
                                            <Button size="sm" variant="outline" onClick={() => kunci(b.id)}>
                                                Kunci
                                            </Button>
                                        ) : (
                                            <span className="text-xs text-muted-foreground">Terkunci</span>
                                        )}
                                    </TableCell>
                                </TableRow>
                            ))}
                            {daftar.data.length === 0 && (
                                <TableRow>
                                    <TableCell colSpan={7} className="text-center text-muted-foreground">
                                        Belum ada gabungan.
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
                        <DialogTitle>Gabung billing</DialogTitle>
                    </DialogHeader>

                    <div className="grid grid-cols-2 gap-3">
                        <div>
                            <Label>Pendaftaran ID</Label>
                            <Input value={form.pendaftaran_id} onChange={(e) => ubah('pendaftaran_id', e.target.value)} placeholder="1" />
                        </div>
                        <div>
                            <Label>Pasien ID</Label>
                            <Input value={form.pasien_id} onChange={(e) => ubah('pasien_id', e.target.value)} placeholder="opsional" />
                        </div>
                        <div>
                            <Label>Tanggal masuk</Label>
                            <Input type="date" value={form.tanggal_masuk} onChange={(e) => ubah('tanggal_masuk', e.target.value)} />
                        </div>
                        <div>
                            <Label>Tanggal keluar</Label>
                            <Input type="date" value={form.tanggal_keluar} onChange={(e) => ubah('tanggal_keluar', e.target.value)} />
                        </div>
                        <div>
                            <Label>Ruang</Label>
                            <Input value={form.nama_ruang} onChange={(e) => ubah('nama_ruang', e.target.value)} placeholder="Melati" />
                        </div>
                        <div>
                            <Label>Kelas</Label>
                            <Input value={form.kelas} onChange={(e) => ubah('kelas', e.target.value)} placeholder="2" />
                        </div>
                        <div>
                            <Label>Total visite</Label>
                            <Input value={form.total_visite} onChange={(e) => ubah('total_visite', e.target.value)} placeholder="0" />
                        </div>
                        <div>
                            <Label>Total tindakan</Label>
                            <Input value={form.total_tindakan} onChange={(e) => ubah('total_tindakan', e.target.value)} placeholder="0" />
                        </div>
                        <div>
                            <Label>Total obat</Label>
                            <Input value={form.total_obat} onChange={(e) => ubah('total_obat', e.target.value)} placeholder="0" />
                        </div>
                    </div>

                    <DialogFooter>
                        <Button variant="outline" onClick={() => setBuka(false)}>
                            Batal
                        </Button>
                        <Button onClick={simpan} disabled={form.pendaftaran_id === '' || form.tanggal_masuk === ''}>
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
