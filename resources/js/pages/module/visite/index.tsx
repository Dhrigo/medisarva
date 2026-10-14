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
import { Textarea } from '@/components/ui/textarea';
import AppLayout from '@/layouts/app-layout';
import { Head, router, usePage } from '@inertiajs/react';
import { Stethoscope } from 'lucide-react';
import { useState } from 'react';

interface Dokter {
    id: number;
    nama: string;
}

interface VisiteRow {
    id: number;
    pendaftaran_id: number | null;
    pasien_id: number | null;
    dokter_id: number;
    tanggal: string;
    jam: string | null;
    catatan: string | null;
    status: string;
    dokter?: { id: number; nama: string } | null;
    pasien?: { id: number; nama: string } | null;
}

interface Daftar {
    data: VisiteRow[];
    current_page: number;
    last_page: number;
    total: number;
}

interface PageProps {
    daftar: Daftar;
    dokters: Dokter[];
    filter?: { tanggal?: string; q?: string };
    flash?: { success?: string; error?: string };
}

function statusVariant(status: string): 'default' | 'outline' | 'secondary' | 'destructive' {
    if (status === 'selesai') return 'secondary';
    if (status === 'batal') return 'destructive';
    return 'default';
}

function Index() {
    const { daftar, dokters, filter, flash } = usePage().props as unknown as PageProps;

    const [tanggal, setTanggal] = useState(filter?.tanggal ?? '');
    const [q, setQ] = useState(filter?.q ?? '');

    const [dialog, setDialog] = useState(false);
    const [dokterId, setDokterId] = useState('');
    const [tanggalBaru, setTanggalBaru] = useState('');
    const [jam, setJam] = useState('');
    const [catatan, setCatatan] = useState('');

    const cari = () => {
        router.get('/visite', { tanggal: tanggal || undefined, q: q || undefined }, { preserveState: true });
    };

    const catat = () => {
        if (dokterId === '' || tanggalBaru === '') return;

        router.post(
            '/visite',
            {
                dokter_id: Number(dokterId),
                tanggal: tanggalBaru,
                jam: jam || undefined,
                catatan: catatan || undefined,
            },
            {
                onSuccess: () => {
                    setDialog(false);
                    setDokterId('');
                    setTanggalBaru('');
                    setJam('');
                    setCatatan('');
                },
            },
        );
    };

    const selesai = (id: number) => {
        router.post(`/visite/${id}/selesai`);
    };

    const batal = (id: number) => {
        router.post(`/visite/${id}/batal`);
    };

    return (
        <>
            <Head title="Visite Dokter" />

            <div className="space-y-4">
                <div className="flex items-start justify-between gap-2">
                    <div>
                        <h1 className="flex items-center gap-2 text-2xl font-semibold">
                            <Stethoscope className="h-6 w-6" />
                            Visite Dokter
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            {daftar.total} visite tercatat. Satu dokter satu tanggal satu pendaftaran hanya dicatat sekali.
                        </p>
                    </div>
                    <Button onClick={() => setDialog(true)}>Catat Visite</Button>
                </div>

                {flash?.success && <p className="text-sm text-emerald-700">{flash.success}</p>}
                {flash?.error && <p className="text-sm text-destructive">{flash.error}</p>}

                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">Filter</CardTitle>
                    </CardHeader>
                    <CardContent className="flex flex-wrap items-end gap-2 pt-6">
                        <div>
                            <Label htmlFor="filter-tanggal">Tanggal</Label>
                            <Input
                                id="filter-tanggal"
                                type="date"
                                value={tanggal}
                                onChange={(e) => setTanggal(e.target.value)}
                                className="mt-1"
                            />
                        </div>
                        <div>
                            <Label htmlFor="filter-q">Nama dokter</Label>
                            <Input
                                id="filter-q"
                                value={q}
                                onChange={(e) => setQ(e.target.value)}
                                placeholder="Cari dokter…"
                                className="mt-1"
                            />
                        </div>
                        <Button variant="outline" onClick={cari}>Cari</Button>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">Daftar Visite</CardTitle>
                    </CardHeader>
                    <CardContent className="pt-6">
                        {daftar.data.length === 0 ? (
                            <p className="text-sm text-muted-foreground">Belum ada visite.</p>
                        ) : (
                            <ul className="space-y-2">
                                {daftar.data.map((v) => (
                                    <li key={v.id} className="flex items-center justify-between gap-2 rounded-md border p-2">
                                        <div className="text-sm">
                                            <p className="font-medium">{v.dokter?.nama ?? `Dokter #${v.dokter_id}`}</p>
                                            <p className="text-xs text-muted-foreground">
                                                {String(v.tanggal).slice(0, 10)}
                                                {v.jam ? ` · ${v.jam}` : ''}
                                                {v.pasien?.nama ? ` · ${v.pasien.nama}` : ''}
                                                {v.catatan ? ` · ${v.catatan}` : ''}
                                            </p>
                                        </div>
                                        <div className="flex items-center gap-2">
                                            <Badge variant={statusVariant(v.status)}>{v.status}</Badge>
                                            {v.status === 'terjadwal' && (
                                                <>
                                                    <Button size="sm" variant="outline" onClick={() => selesai(v.id)}>
                                                        Selesai
                                                    </Button>
                                                    <Button size="sm" variant="outline" onClick={() => batal(v.id)}>
                                                        Batal
                                                    </Button>
                                                </>
                                            )}
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        )}

                        {daftar.last_page > 1 && (
                            <div className="mt-4 flex items-center gap-2 text-sm">
                                <span>Halaman {daftar.current_page} dari {daftar.last_page}</span>
                                {daftar.current_page > 1 && (
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        onClick={() => router.get('/visite', { page: daftar.current_page - 1, tanggal: tanggal || undefined, q: q || undefined })}
                                    >
                                        Sebelumnya
                                    </Button>
                                )}
                                {daftar.current_page < daftar.last_page && (
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        onClick={() => router.get('/visite', { page: daftar.current_page + 1, tanggal: tanggal || undefined, q: q || undefined })}
                                    >
                                        Berikutnya
                                    </Button>
                                )}
                            </div>
                        )}
                    </CardContent>
                </Card>
            </div>

            <Dialog open={dialog} onOpenChange={(v) => !v && setDialog(false)}>
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>Catat Visite</DialogTitle>
                    </DialogHeader>

                    <div className="space-y-3">
                        <div>
                            <Label>Dokter</Label>
                            <Select value={dokterId} onValueChange={setDokterId}>
                                <SelectTrigger className="mt-1">
                                    <SelectValue placeholder="Pilih dokter" />
                                </SelectTrigger>
                                <SelectContent>
                                    {dokters.map((d) => (
                                        <SelectItem key={d.id} value={String(d.id)}>
                                            {d.nama}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>

                        <div className="grid grid-cols-2 gap-2">
                            <div>
                                <Label htmlFor="visite-tanggal">Tanggal</Label>
                                <Input
                                    id="visite-tanggal"
                                    type="date"
                                    value={tanggalBaru}
                                    onChange={(e) => setTanggalBaru(e.target.value)}
                                    className="mt-1"
                                />
                            </div>
                            <div>
                                <Label htmlFor="visite-jam">Jam</Label>
                                <Input
                                    id="visite-jam"
                                    type="time"
                                    value={jam}
                                    onChange={(e) => setJam(e.target.value)}
                                    className="mt-1"
                                />
                            </div>
                        </div>

                        <div>
                            <Label htmlFor="visite-catatan">Catatan</Label>
                            <Textarea
                                id="visite-catatan"
                                value={catatan}
                                onChange={(e) => setCatatan(e.target.value)}
                                rows={3}
                                className="mt-1"
                                placeholder="Catatan visite (opsional)."
                            />
                        </div>
                    </div>

                    <DialogFooter>
                        <Button variant="outline" onClick={() => setDialog(false)}>Batal</Button>
                        <Button onClick={catat} disabled={dokterId === '' || tanggalBaru === ''}>
                            Simpan
                        </Button>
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
