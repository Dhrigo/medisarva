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
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { Head, router, usePage } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';
import { useState } from 'react';
import { BedDouble, LogOut } from 'lucide-react';

interface Kosong {
    id: number;
    nama_tempat_tidur: string;
    nama_kamar: string;
    kelas: number;
    nama_ruangan: string;
    jenis_ruang: string;
    tarif_harian: number | null;
}

interface Permintaan {
    id: number;
    kelas_direncanakan: number | null;
    kelas_alternatif: number | null;
    prioritas: number;
    nama_pasien: string | null;
}

interface PageProps {
    kosong: Kosong[];
    jumlahPerJenis: Record<string, number>;
    totalKosong: number;
    permintaan: Permintaan[];
    flash?: { success?: string; error?: string };
}

function Index() {
    const { kosong, jumlahPerJenis, totalKosong, permintaan, flash } = usePage().props as unknown as PageProps;

    const [dialog, setDialog] = useState<{ permintaanId: number } | null>(null);
    const [pilihanTidur, setPilihanTidur] = useState('');
    const [dialogLepas, setDialogLepas] = useState<number | null>(null);
    const [alasanLepas, setAlasanLepas] = useState('');

    const kohirkan = () => {
        if (dialog === null || pilihanTidur === '') return;

        router.post(
            '/rawat-inap/tempat-tidur/kohirkan',
            { permintaan_id: dialog.permintaanId, tempat_tidur_id: Number(pilihanTidur) },
            { onSuccess: () => setDialog(null) },
        );
    };

    const lepas = () => {
        if (dialogLepas === null || alasanLepas.trim().length < 5) return;

        router.post(
            '/rawat-inap/tempat-tidur/lepas',
            { permintaan_id: dialogLepas, alasan: alasanLepas },
            {
                onSuccess: () => {
                    setDialogLepas(null);
                    setAlasanLepas('');
                },
            },
        );
    };

    return (
        <>
            <Head title="Tempat Tidur Rawat Inap" />

            <div className="space-y-4">
                <div>
                    <h1 className="flex items-center gap-2 text-2xl font-semibold">
                        <BedDouble className="h-6 w-6" />
                        Tempat Tidur
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        {totalKosong} tempat tidur kosong. Penugasan bersifat atomik: dua operator hanya satu yang berhasil.
                    </p>
                </div>

                {flash?.success && <p className="text-sm text-emerald-700">{flash.success}</p>}
                {flash?.error && <p className="text-sm text-destructive">{flash.error}</p>}

                <div className="flex flex-wrap gap-2">
                    {Object.entries(jumlahPerJenis).map(([jenis, jumlah]) => (
                        <Badge key={jenis} variant="outline">
                            {jenis}: {jumlah}
                        </Badge>
                    ))}
                </div>

                <div className="grid gap-4 lg:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">Permintaan Menunggu</CardTitle>
                        </CardHeader>
                        <CardContent className="pt-6">
                            {permintaan.length === 0 ? (
                                <p className="text-sm text-muted-foreground">Tidak ada permintaan.</p>
                            ) : (
                                <ul className="space-y-2">
                                    {permintaan.map((p) => (
                                        <li key={p.id} className="flex items-center justify-between rounded-md border p-2">
                                            <div className="text-sm">
                                                <p className="font-medium">{p.nama_pasien ?? 'Pasien tidak tercatat'}</p>
                                                <p className="text-xs text-muted-foreground">
                                                    Prioritas {p.prioritas}
                                                    {p.kelas_direncanakan ? ` · Kelas ${p.kelas_direncanakan}` : ''}
                                                    {p.kelas_alternatif ? ` · Alt ${p.kelas_alternatif}` : ''}
                                                </p>
                                            </div>
                                            <Button size="sm" onClick={() => setDialog({ permintaanId: p.id })}>
                                                Tugaskan
                                            </Button>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">Tempat Tidur Kosong</CardTitle>
                        </CardHeader>
                        <CardContent className="pt-6">
                            {kosong.length === 0 ? (
                                <p className="text-sm text-muted-foreground">Tidak ada tempat tidur kosong.</p>
                            ) : (
                                <ul className="max-h-80 space-y-2 overflow-y-auto">
                                    {kosong.map((k) => (
                                        <li key={k.id} className="rounded-md border p-2 text-sm">
                                            <p className="font-medium">
                                                {k.nama_tempat_tidur}
                                                <span className="text-xs text-muted-foreground">
                                                    {' '}
                                                    · {k.nama_kamar} · {k.nama_ruangan}
                                                </span>
                                            </p>
                                            <p className="text-xs text-muted-foreground">
                                                Kelas {k.kelas}
                                                {k.tarif_harian ? ` · ${k.tarif_harian}/hari` : ''}
                                            </p>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </CardContent>
                    </Card>
                </div>
            </div>

            <Dialog open={dialog !== null} onOpenChange={(v) => !v && setDialog(null)}>
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>Tugaskan Tempat Tidur</DialogTitle>
                    </DialogHeader>

                    <div>
                        <Label>Tempat tidur kosong</Label>
                        <Select value={pilihanTidur} onValueChange={setPilihanTidur}>
                            <SelectTrigger className="mt-1">
                                <SelectValue placeholder="Pilih tempat tidur" />
                            </SelectTrigger>
                            <SelectContent>
                                {kosong.map((k) => (
                                    <SelectItem key={k.id} value={String(k.id)}>
                                        {k.nama_tempat_tidur} · {k.nama_kamar} · {k.nama_ruangan}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </div>

                    <DialogFooter>
                        <Button variant="outline" onClick={() => setDialog(null)}>Batal</Button>
                        <Button onClick={kohirkan} disabled={pilihanTidur === ''}>Tugaskan</Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>

            <Dialog open={dialogLepas !== null} onOpenChange={(v) => !v && setDialogLepas(null)}>
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle className="flex items-center gap-2">
                            <LogOut className="h-4 w-4" /> Lepas Tempat Tidur
                        </DialogTitle>
                    </DialogHeader>

                    <div>
                        <Label htmlFor="alasan-lepas">Alasan</Label>
                        <Textarea
                            id="alasan-lepas"
                            value={alasanLepas}
                            onChange={(e) => setAlasanLepas(e.target.value)}
                            rows={3}
                            className="mt-1"
                            placeholder="Pasien dipindah, pulang, atau permintaan batal."
                        />
                        {alasanLepas.length > 0 && alasanLepas.trim().length < 5 && (
                            <p className="mt-1 text-sm text-destructive">Minimal 5 karakter.</p>
                        )}
                    </div>

                    <DialogFooter>
                        <Button variant="outline" onClick={() => setDialogLepas(null)}>Batal</Button>
                        <Button onClick={lepas} disabled={alasanLepas.trim().length < 5}>Lepas</Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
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