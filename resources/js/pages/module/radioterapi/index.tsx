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
import { Radiation } from 'lucide-react';
import { useState } from 'react';

interface JadwalRow {
    id: number;
    pasien_id: number;
    tanggal: string;
    fraksi_ke: number;
    dosis_gray: number;
    jenis: string;
    status: string;
    catatan: string | null;
}

interface Daftar {
    data: JadwalRow[];
    current_page: number;
    last_page: number;
    total: number;
}

interface PageProps {
    daftar: Daftar;
    flash?: { success?: string; error?: string };
}

function statusVariant(status: string): 'default' | 'outline' | 'secondary' | 'destructive' {
    if (status === 'selesai') return 'secondary';
    if (status === 'batal') return 'destructive';
    return 'default';
}

function Index() {
    const { daftar, flash } = usePage().props as unknown as PageProps;

    const [dialog, setDialog] = useState(false);
    const [pasienId, setPasienId] = useState('');
    const [tanggal, setTanggal] = useState('');
    const [fraksiKe, setFraksiKe] = useState('1');
    const [dosis, setDosis] = useState('');
    const [jenis, setJenis] = useState('eksternal');
    const [catatan, setCatatan] = useState('');

    const jadwalkan = () => {
        if (pasienId === '' || tanggal === '' || fraksiKe === '' || dosis === '') return;

        router.post(
            '/radioterapi',
            {
                pasien_id: Number(pasienId),
                tanggal,
                fraksi_ke: Number(fraksiKe),
                dosis_gray: Number(dosis),
                jenis,
                catatan: catatan || undefined,
            },
            {
                onSuccess: () => {
                    setDialog(false);
                    setPasienId('');
                    setTanggal('');
                    setFraksiKe('1');
                    setDosis('');
                    setJenis('eksternal');
                    setCatatan('');
                },
            },
        );
    };

    const selesai = (id: number) => {
        router.post(`/radioterapi/${id}/selesai`);
    };

    const batal = (id: number) => {
        router.post(`/radioterapi/${id}/batal`);
    };

    return (
        <>
            <Head title="Radioterapi" />

            <div className="space-y-4">
                <div className="flex items-start justify-between gap-2">
                    <div>
                        <h1 className="flex items-center gap-2 text-2xl font-semibold">
                            <Radiation className="h-6 w-6" />
                            Radioterapi
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            {daftar.total} fraksi terjadwal. Nomor fraksi wajib berurutan per pasien.
                        </p>
                    </div>
                    <Button onClick={() => setDialog(true)}>Jadwalkan Fraksi</Button>
                </div>

                {flash?.success && <p className="text-sm text-emerald-700">{flash.success}</p>}
                {flash?.error && <p className="text-sm text-destructive">{flash.error}</p>}

                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">Daftar Fraksi</CardTitle>
                    </CardHeader>
                    <CardContent className="pt-6">
                        {daftar.data.length === 0 ? (
                            <p className="text-sm text-muted-foreground">Belum ada jadwal fraksi.</p>
                        ) : (
                            <ul className="space-y-2">
                                {daftar.data.map((j) => (
                                    <li key={j.id} className="flex items-center justify-between gap-2 rounded-md border p-2">
                                        <div className="text-sm">
                                            <p className="font-medium">
                                                Pasien #{j.pasien_id} · Fraksi {j.fraksi_ke} · {j.dosis_gray} Gy · {j.jenis}
                                            </p>
                                            <p className="text-xs text-muted-foreground">
                                                {String(j.tanggal).slice(0, 10)}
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
                                        onClick={() => router.get('/radioterapi', { page: daftar.current_page - 1 })}
                                    >
                                        Sebelumnya
                                    </Button>
                                )}
                                {daftar.current_page < daftar.last_page && (
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        onClick={() => router.get('/radioterapi', { page: daftar.current_page + 1 })}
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
                        <DialogTitle>Jadwalkan Fraksi</DialogTitle>
                    </DialogHeader>

                    <div className="space-y-3">
                        <div className="grid grid-cols-2 gap-2">
                            <div>
                                <Label htmlFor="radio-pasien">ID Pasien</Label>
                                <Input
                                    id="radio-pasien"
                                    type="number"
                                    min={1}
                                    value={pasienId}
                                    onChange={(e) => setPasienId(e.target.value)}
                                    className="mt-1"
                                    placeholder="ID pasien"
                                />
                            </div>
                            <div>
                                <Label htmlFor="radio-tanggal">Tanggal</Label>
                                <Input
                                    id="radio-tanggal"
                                    type="date"
                                    value={tanggal}
                                    onChange={(e) => setTanggal(e.target.value)}
                                    className="mt-1"
                                />
                            </div>
                        </div>

                        <div className="grid grid-cols-2 gap-2">
                            <div>
                                <Label htmlFor="radio-fraksi">Fraksi ke-</Label>
                                <Input
                                    id="radio-fraksi"
                                    type="number"
                                    min={1}
                                    value={fraksiKe}
                                    onChange={(e) => setFraksiKe(e.target.value)}
                                    className="mt-1"
                                />
                            </div>
                            <div>
                                <Label htmlFor="radio-dosis">Dosis (Gy)</Label>
                                <Input
                                    id="radio-dosis"
                                    type="number"
                                    min={0}
                                    step="0.01"
                                    value={dosis}
                                    onChange={(e) => setDosis(e.target.value)}
                                    className="mt-1"
                                    placeholder="cth. 2.00"
                                />
                            </div>
                        </div>

                        <div>
                            <Label>Jenis</Label>
                            <Select value={jenis} onValueChange={setJenis}>
                                <SelectTrigger className="mt-1">
                                    <SelectValue placeholder="Pilih jenis" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="eksternal">Eksternal</SelectItem>
                                    <SelectItem value="braki">Braki</SelectItem>
                                    <SelectItem value="nuklir">Nuklir</SelectItem>
                                </SelectContent>
                            </Select>
                        </div>

                        <div>
                            <Label htmlFor="radio-catatan">Catatan</Label>
                            <Textarea
                                id="radio-catatan"
                                value={catatan}
                                onChange={(e) => setCatatan(e.target.value)}
                                rows={3}
                                className="mt-1"
                                placeholder="Catatan fraksi (opsional)."
                            />
                        </div>
                    </div>

                    <DialogFooter>
                        <Button variant="outline" onClick={() => setDialog(false)}>Batal</Button>
                        <Button
                            onClick={jadwalkan}
                            disabled={pasienId === '' || tanggal === '' || fraksiKe === '' || dosis === ''}
                        >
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
