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
import { Activity } from 'lucide-react';
import { useState } from 'react';

interface Ruang {
    id: number;
    jenis: string;
    nama_ruang: string;
    kapasitas: number;
    terisi: number;
}

interface PenilaianRow {
    id: number;
    layanan_id: number | null;
    pasien_id: number;
    tanggal: string;
    ventilator: boolean;
    skor: number;
    kategori: string;
    catatan: string | null;
    layanan?: { id: number; jenis: string; nama_ruang: string } | null;
}

interface Daftar {
    data: PenilaianRow[];
    current_page: number;
    last_page: number;
    total: number;
}

interface PageProps {
    daftar: Daftar;
    ruangs: Ruang[];
    flash?: { success?: string; error?: string };
}

function kategoriVariant(kategori: string): 'default' | 'outline' | 'secondary' | 'destructive' {
    if (kategori === 'berat') return 'destructive';
    if (kategori === 'sedang') return 'secondary';
    return 'default';
}

function Index() {
    const { daftar, ruangs, flash } = usePage().props as unknown as PageProps;

    const [dialog, setDialog] = useState(false);
    const [layananId, setLayananId] = useState('');
    const [pasienId, setPasienId] = useState('');
    const [tanggal, setTanggal] = useState('');
    const [ventilator, setVentilator] = useState(false);
    const [skor, setSkor] = useState('');
    const [catatan, setCatatan] = useState('');

    const simpan = () => {
        if (pasienId === '' || tanggal === '' || skor === '') return;

        router.post(
            '/icu',
            {
                layanan_id: layananId === '' ? null : Number(layananId),
                pasien_id: Number(pasienId),
                tanggal,
                ventilator,
                skor: Number(skor),
                catatan: catatan || undefined,
            },
            {
                onSuccess: () => {
                    setDialog(false);
                    setLayananId('');
                    setPasienId('');
                    setTanggal('');
                    setVentilator(false);
                    setSkor('');
                    setCatatan('');
                },
            },
        );
    };

    return (
        <>
            <Head title="Penilaian ICU" />

            <div className="space-y-4">
                <div className="flex items-start justify-between gap-2">
                    <div>
                        <h1 className="flex items-center gap-2 text-2xl font-semibold">
                            <Activity className="h-6 w-6" />
                            Penilaian ICU
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            {daftar.total} penilaian tercatat. Kategori dihitung server dari skor; ventilator
                            membutuhkan skor minimal 40.
                        </p>
                    </div>
                    <Button onClick={() => setDialog(true)}>Catat Penilaian</Button>
                </div>

                {flash?.success && <p className="text-sm text-emerald-700">{flash.success}</p>}
                {flash?.error && <p className="text-sm text-destructive">{flash.error}</p>}

                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">Ruang Intensif Aktif</CardTitle>
                    </CardHeader>
                    <CardContent className="pt-6">
                        {ruangs.length === 0 ? (
                            <p className="text-sm text-muted-foreground">Belum ada ruang ICU/HCU/NICU aktif.</p>
                        ) : (
                            <ul className="space-y-2">
                                {ruangs.map((r) => (
                                    <li key={r.id} className="flex items-center justify-between gap-2 rounded-md border p-2">
                                        <div className="text-sm">
                                            <p className="font-medium">{r.nama_ruang}</p>
                                            <p className="text-xs text-muted-foreground">
                                                {r.jenis} · Terisi {r.terisi}/{r.kapasitas}
                                            </p>
                                        </div>
                                        <Badge variant="outline">{r.jenis}</Badge>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">Daftar Penilaian</CardTitle>
                    </CardHeader>
                    <CardContent className="pt-6">
                        {daftar.data.length === 0 ? (
                            <p className="text-sm text-muted-foreground">Belum ada penilaian.</p>
                        ) : (
                            <ul className="space-y-2">
                                {daftar.data.map((n) => (
                                    <li key={n.id} className="flex items-center justify-between gap-2 rounded-md border p-2">
                                        <div className="text-sm">
                                            <p className="font-medium">Pasien #{n.pasien_id}</p>
                                            <p className="text-xs text-muted-foreground">
                                                {String(n.tanggal).slice(0, 10)}
                                                {` · Skor ${n.skor}`}
                                                {n.ventilator ? ' · Ventilator' : ''}
                                                {n.layanan?.nama_ruang ? ` · ${n.layanan.nama_ruang}` : ''}
                                                {n.catatan ? ` · ${n.catatan}` : ''}
                                            </p>
                                        </div>
                                        <Badge variant={kategoriVariant(n.kategori)}>{n.kategori}</Badge>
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
                                        onClick={() => router.get('/icu', { page: daftar.current_page - 1 })}
                                    >
                                        Sebelumnya
                                    </Button>
                                )}
                                {daftar.current_page < daftar.last_page && (
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        onClick={() => router.get('/icu', { page: daftar.current_page + 1 })}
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
                        <DialogTitle>Catat Penilaian ICU</DialogTitle>
                    </DialogHeader>

                    <div className="space-y-3">
                        <div>
                            <Label>Ruang</Label>
                            <Select value={layananId} onValueChange={setLayananId}>
                                <SelectTrigger className="mt-1">
                                    <SelectValue placeholder="Pilih ruang (opsional)" />
                                </SelectTrigger>
                                <SelectContent>
                                    {ruangs.map((r) => (
                                        <SelectItem key={r.id} value={String(r.id)}>
                                            {r.nama_ruang} ({r.jenis})
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>

                        <div className="grid grid-cols-2 gap-2">
                            <div>
                                <Label htmlFor="icu-pasien">Pasien ID</Label>
                                <Input
                                    id="icu-pasien"
                                    type="number"
                                    min={1}
                                    value={pasienId}
                                    onChange={(e) => setPasienId(e.target.value)}
                                    className="mt-1"
                                />
                            </div>
                            <div>
                                <Label htmlFor="icu-tanggal">Tanggal</Label>
                                <Input
                                    id="icu-tanggal"
                                    type="date"
                                    value={tanggal}
                                    onChange={(e) => setTanggal(e.target.value)}
                                    className="mt-1"
                                />
                            </div>
                        </div>

                        <div className="grid grid-cols-2 gap-2">
                            <div>
                                <Label htmlFor="icu-skor">Skor (0-100)</Label>
                                <Input
                                    id="icu-skor"
                                    type="number"
                                    min={0}
                                    max={100}
                                    value={skor}
                                    onChange={(e) => setSkor(e.target.value)}
                                    className="mt-1"
                                />
                            </div>
                            <div className="flex items-end gap-2 pb-1">
                                <input
                                    id="icu-ventilator"
                                    type="checkbox"
                                    checked={ventilator}
                                    onChange={(e) => setVentilator(e.target.checked)}
                                    className="h-4 w-4"
                                />
                                <Label htmlFor="icu-ventilator">Ventilator</Label>
                            </div>
                        </div>

                        <div>
                            <Label htmlFor="icu-catatan">Catatan</Label>
                            <Textarea
                                id="icu-catatan"
                                value={catatan}
                                onChange={(e) => setCatatan(e.target.value)}
                                rows={3}
                                className="mt-1"
                                placeholder="Catatan penilaian (opsional)."
                            />
                        </div>
                    </div>

                    <DialogFooter>
                        <Button variant="outline" onClick={() => setDialog(false)}>Batal</Button>
                        <Button onClick={simpan} disabled={pasienId === '' || tanggal === '' || skor === ''}>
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
