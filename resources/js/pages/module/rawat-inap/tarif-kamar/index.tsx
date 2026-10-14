import { Badge } from '@/components/ui/badge';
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
import { BedDouble } from 'lucide-react';

interface Tarif {
    id: number;
    kode_kamar: string | null;
    nama_ruang: string;
    kelas: string;
    tarif_per_hari: number | string;
    aktif: boolean;
}

interface PageProps {
    daftar: { data: Tarif[]; total: number };
    flash?: { success?: string; error?: string };
}

const KELAS = ['1', '2', '3', 'VIP', 'VVIP'];

const awal = {
    kode_kamar: '',
    nama_ruang: '',
    kelas: '2',
    tarif_per_hari: '',
    aktif: true,
};

function Index() {
    const { daftar, flash } = usePage().props as unknown as PageProps;
    const [buka, setBuka] = useState(false);
    const [sunting, setSunting] = useState<Tarif | null>(null);
    const [form, setForm] = useState(awal);

    const ubah = (kunci: keyof typeof awal, nilai: string | boolean) => {
        setForm((f) => ({ ...f, [kunci]: nilai }));
    };

    const mulaiTambah = () => {
        setSunting(null);
        setForm(awal);
        setBuka(true);
    };

    const mulaiSunting = (t: Tarif) => {
        setSunting(t);
        setForm({
            kode_kamar: t.kode_kamar ?? '',
            nama_ruang: t.nama_ruang,
            kelas: t.kelas,
            tarif_per_hari: String(t.tarif_per_hari),
            aktif: t.aktif,
        });
        setBuka(true);
    };

    const simpan = () => {
        if (form.nama_ruang.trim() === '' || form.tarif_per_hari === '') return;

        const payload = {
            kode_kamar: form.kode_kamar === '' ? null : form.kode_kamar,
            nama_ruang: form.nama_ruang,
            kelas: form.kelas,
            tarif_per_hari: Number(form.tarif_per_hari),
            aktif: form.aktif,
        };

        const opsi = {
            preserveScroll: true,
            onSuccess: () => {
                setBuka(false);
                setSunting(null);
                setForm(awal);
            },
        };

        if (sunting) {
            router.put(`/rawat-inap/tarif-kamar/${sunting.id}`, payload, opsi);
        } else {
            router.post('/rawat-inap/tarif-kamar', payload, opsi);
        }
    };

    const hapus = (id: number) => {
        router.delete(`/rawat-inap/tarif-kamar/${id}`, { preserveScroll: true });
    };

    return (
        <div className="space-y-4 p-4">
            <Head title="Tarif Kamar" />

            <div>
                <h1 className="flex items-center gap-2 text-2xl font-semibold">
                    <BedDouble className="h-6 w-6" />
                    Tarif Kamar
                </h1>
                <p className="text-sm text-muted-foreground">
                    {daftar.total} tarif. Kunci [ruang, kelas] bersifat unik dan idempoten.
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
                    <CardTitle>Daftar tarif</CardTitle>
                    <Button size="sm" onClick={mulaiTambah}>
                        Tambah tarif
                    </Button>
                </CardHeader>
                <CardContent>
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Ruang</TableHead>
                                <TableHead>Kelas</TableHead>
                                <TableHead>Tarif/hari</TableHead>
                                <TableHead>Status</TableHead>
                                <TableHead>Aksi</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {daftar.data.map((t) => (
                                <TableRow key={t.id}>
                                    <TableCell className="font-medium">{t.nama_ruang}</TableCell>
                                    <TableCell>{t.kelas}</TableCell>
                                    <TableCell>{t.tarif_per_hari}</TableCell>
                                    <TableCell>
                                        <Badge variant={t.aktif ? 'default' : 'outline'}>
                                            {t.aktif ? 'Aktif' : 'Nonaktif'}
                                        </Badge>
                                    </TableCell>
                                    <TableCell className="flex gap-1">
                                        <Button size="sm" variant="outline" onClick={() => mulaiSunting(t)}>
                                            Ubah
                                        </Button>
                                        <Button size="sm" variant="ghost" onClick={() => hapus(t.id)}>
                                            Hapus
                                        </Button>
                                    </TableCell>
                                </TableRow>
                            ))}
                            {daftar.data.length === 0 && (
                                <TableRow>
                                    <TableCell colSpan={5} className="text-center text-muted-foreground">
                                        Belum ada tarif.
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
                        <DialogTitle>{sunting ? 'Ubah tarif kamar' : 'Tambah tarif kamar'}</DialogTitle>
                    </DialogHeader>

                    <div className="grid grid-cols-2 gap-3">
                        <div>
                            <Label>Nama ruang</Label>
                            <Input
                                value={form.nama_ruang}
                                onChange={(e) => ubah('nama_ruang', e.target.value)}
                                placeholder="Melati"
                            />
                        </div>
                        <div>
                            <Label>Kelas</Label>
                            <Select value={form.kelas} onValueChange={(v) => ubah('kelas', v)}>
                                <SelectTrigger>
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    {KELAS.map((k) => (
                                        <SelectItem key={k} value={k}>
                                            {k}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>
                        <div>
                            <Label>Kode kamar</Label>
                            <Input
                                value={form.kode_kamar}
                                onChange={(e) => ubah('kode_kamar', e.target.value)}
                                placeholder="KM-101"
                            />
                        </div>
                        <div>
                            <Label>Tarif per hari</Label>
                            <Input
                                type="number"
                                min={0}
                                value={form.tarif_per_hari}
                                onChange={(e) => ubah('tarif_per_hari', e.target.value)}
                                placeholder="350000"
                            />
                        </div>
                    </div>

                    <DialogFooter>
                        <Button variant="outline" onClick={() => setBuka(false)}>
                            Batal
                        </Button>
                        <Button onClick={simpan} disabled={form.nama_ruang.trim() === '' || form.tarif_per_hari === ''}>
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
