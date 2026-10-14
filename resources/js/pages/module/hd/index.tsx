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
import { Droplets } from 'lucide-react';
import { useState } from 'react';

interface Ruang {
    id: number;
    jenis: string;
    nama_ruang: string;
    kapasitas: number;
    terisi: number;
}

interface JadwalRow {
    id: number;
    pasien_id: number;
    layanan_id: number | null;
    tanggal: string;
    sesi: number;
    status: string;
    catatan: string | null;
    layanan?: { id: number; jenis: string; nama_ruang: string } | null;
}

interface Daftar {
    data: JadwalRow[];
    current_page: number;
    last_page: number;
    total: number;
}

interface PageProps {
    daftar: Daftar;
    ruangs: Ruang[];
    flash?: { success?: string; error?: string };
}

function statusVariant(status: string): 'default' | 'outline' | 'secondary' | 'destructive' {
    if (status === 'selesai') return 'secondary';
    if (status === 'batal') return 'destructive';
    return 'default';
}

function Index() {
    const { daftar, ruangs, flash } = usePage().props as unknown as PageProps;

    const [dialog, setDialog] = useState(false);
    const [pasienId, setPasienId] = useState('');
    const [layananId, setLayananId] = useState('');
    const [tanggal, setTanggal] = useState('');
    const [sesi, setSesi] = useState('1');
    const [catatan, setCatatan] = useState('');

    const simpan = () => {
        if (pasienId === '' || tanggal === '') return;

        router.post(
            '/hd',
            {
                pasien_id: Number(pasienId),
                layanan_id: layananId === '' ? null : Number(layananId),
                tanggal,
                sesi: Number(sesi),
                catatan: catatan || undefined,
            },
            {
                onSuccess: () => {
                    setDialog(false);
                    setPasienId('');
                    setLayananId('');
                    setTanggal('');
                    setSesi('1');
                    setCatatan('');
                },
            },
        );
    };

    const selesai = (id: number) => {
        router.post(`/hd/${id}/selesai`);
    };

    const batal = (id: number) => {
        router.post(`/hd/${id}/batal`);
    };

    return (
        <>
            <Head title="Jadwal Hemodialisa" />

            <div className="space-y-4">
                <div className="flex items-start justify-between gap-2">
                    <div>
                        <h1 className="flex items-center gap-2 text-2xl font-semibold">
                            <Droplets className="h-6 w-6" />
                            Jadwal Hemodialisa
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            {daftar.total} jadwal tercatat. Satu pasien satu tanggal satu sesi hanya dijadwalkan sekali.
                        </p>
                    </div>
                    <Button onClick={() => setDialog(true)}>Jadwalkan HD</Button>
                </div>

                {flash?.success && <p className="text-sm text-emerald-700">{flash.success}</p>}
                {flash?.error && <p className="text-sm text-destructive">{flash.error}</p>}

                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">Ruang HD Aktif</CardTitle>
                    </CardHeader>
                    <CardContent className="pt-6">
                        {ruangs.length === 0 ? (
                            <p className="text-sm text-muted-foreground">Belum ada ruang HD aktif.</p>
                        ) : (
                            <ul className="space-y-2">
                                {ruangs.map((r) => (
                                    <li key={r.id} className="flex items-center justify-between gap-2 rounded-md border p-2">
                                        <div className="text-sm">
                                            <p className="font-medium">{r.nama_ruang}</p>
                                            <p className="text-xs text-muted-foreground">
                                                Terisi {r.terisi}/{r.kapasitas}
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
                        <CardTitle className="text-base">Daftar Jadwal</CardTitle>
                    </CardHeader>
                    <CardContent className="pt-6">
                        {daftar.data.length === 0 ? (
                            <p className="text-sm text-muted-foreground">Belum ada jadwal.</p>
                        ) : (
                            <ul className="space-y-2">
                                {daftar.data.map((j) => (
                                    <li key={j.id} className="flex items-center justify-between gap-2 rounded-md border p-2">
                                        <div className="text-sm">
                                            <p className="font-medium">Pasien #{j.pasien_id} · Sesi {j.sesi}</p>
                                            <p className="text-xs text-muted-foreground">
                                                {String(j.tanggal).slice(0, 10)}
                                                {j.layanan?.nama_ruang ? ` · ${j.layanan.nama_ruang}` : ''}
                                                {j.catatan ? ` · ${j.catatan}` : ''}
                                            </p>
                                        </div>
                                        <div className="flex items-center gap-2">
                                            <Badge variant={statusVariant(j.status)}>{j.status}</Badge>
                                            {j.status === 'terjadwal' && (
                                                <>
                                                    <Button size="sm" variant="outline" onClick={() => selesai(j.id)}>
                                                        Selesai
                                                    </Button>
                                                    <Button size="sm" variant="outline" onClick={() => batal(j.id)}>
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
                                        onClick={() => router.get('/hd', { page: daftar.current_page - 1 })}
                                    >
                                        Sebelumnya
                                    </Button>
                                )}
                                {daftar.current_page < daftar.last_page && (
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        onClick={() => router.get('/hd', { page: daftar.current_page + 1 })}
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
                        <DialogTitle>Jadwalkan Hemodialisa</DialogTitle>
                    </DialogHeader>

                    <div className="space-y-3">
                        <div>
                            <Label>Ruang HD</Label>
                            <Select value={layananId} onValueChange={setLayananId}>
                                <SelectTrigger className="mt-1">
                                    <SelectValue placeholder="Pilih ruang (opsional)" />
                                </SelectTrigger>
                                <SelectContent>
                                    {ruangs.map((r) => (
                                        <SelectItem key={r.id} value={String(r.id)}>
                                            {r.nama_ruang}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>

                        <div className="grid grid-cols-2 gap-2">
                            <div>
                                <Label htmlFor="hd-pasien">Pasien ID</Label>
                                <Input
                                    id="hd-pasien"
                                    type="number"
                                    min={1}
                                    value={pasienId}
                                    onChange={(e) => setPasienId(e.target.value)}
                                    className="mt-1"
                                />
                            </div>
                            <div>
                                <Label htmlFor="hd-tanggal">Tanggal</Label>
                                <Input
                                    id="hd-tanggal"
                                    type="date"
                                    value={tanggal}
                                    onChange={(e) => setTanggal(e.target.value)}
                                    className="mt-1"
                                />
                            </div>
                        </div>

                        <div>
                            <Label>Sesi</Label>
                            <Select value={sesi} onValueChange={setSesi}>
                                <SelectTrigger className="mt-1">
                                    <SelectValue placeholder="Pilih sesi" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="1">Sesi 1</SelectItem>
                                    <SelectItem value="2">Sesi 2</SelectItem>
                                    <SelectItem value="3">Sesi 3</SelectItem>
                                </SelectContent>
                            </Select>
                        </div>

                        <div>
                            <Label htmlFor="hd-catatan">Catatan</Label>
                            <Textarea
                                id="hd-catatan"
                                value={catatan}
                                onChange={(e) => setCatatan(e.target.value)}
                                rows={3}
                                className="mt-1"
                                placeholder="Catatan jadwal (opsional)."
                            />
                        </div>
                    </div>

                    <DialogFooter>
                        <Button variant="outline" onClick={() => setDialog(false)}>Batal</Button>
                        <Button onClick={simpan} disabled={pasienId === '' || tanggal === ''}>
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
