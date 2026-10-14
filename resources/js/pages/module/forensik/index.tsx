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
import { Scale } from 'lucide-react';
import { useState } from 'react';

interface VisumRow {
    id: number;
    nama: string;
    no_identitas: string | null;
    tanggal: string;
    jenis: string;
    no_surat: string;
    hasil: string | null;
    status: string;
}

interface Daftar {
    data: VisumRow[];
    current_page: number;
    last_page: number;
    total: number;
}

interface PageProps {
    daftar: Daftar;
    flash?: { success?: string; error?: string };
}

function statusVariant(status: string): 'default' | 'outline' | 'secondary' | 'destructive' {
    if (status === 'final') return 'secondary';
    return 'default';
}

function Index() {
    const { daftar, flash } = usePage().props as unknown as PageProps;

    const [dialog, setDialog] = useState(false);
    const [nama, setNama] = useState('');
    const [noIdentitas, setNoIdentitas] = useState('');
    const [tanggal, setTanggal] = useState('');
    const [jenis, setJenis] = useState('hidup');
    const [noSurat, setNoSurat] = useState('');
    const [hasil, setHasil] = useState('');

    const buat = () => {
        if (nama === '' || tanggal === '') return;

        router.post(
            '/forensik',
            {
                nama,
                no_identitas: noIdentitas || undefined,
                tanggal,
                jenis,
                no_surat: noSurat || undefined,
                hasil: hasil || undefined,
            },
            {
                onSuccess: () => {
                    setDialog(false);
                    setNama('');
                    setNoIdentitas('');
                    setTanggal('');
                    setJenis('hidup');
                    setNoSurat('');
                    setHasil('');
                },
            },
        );
    };

    const finalkan = (id: number) => {
        router.post(`/forensik/${id}/final`);
    };

    return (
        <>
            <Head title="Forensik / Visum" />

            <div className="space-y-4">
                <div className="flex items-start justify-between gap-2">
                    <div>
                        <h1 className="flex items-center gap-2 text-2xl font-semibold">
                            <Scale className="h-6 w-6" />
                            Forensik / Visum
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            {daftar.total} visum tercatat. Nomor surat terisi otomatis bila dikosongkan; visum final terkunci.
                        </p>
                    </div>
                    <Button onClick={() => setDialog(true)}>Buat Visum</Button>
                </div>

                {flash?.success && <p className="text-sm text-emerald-700">{flash.success}</p>}
                {flash?.error && <p className="text-sm text-destructive">{flash.error}</p>}

                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">Daftar Visum</CardTitle>
                    </CardHeader>
                    <CardContent className="pt-6">
                        {daftar.data.length === 0 ? (
                            <p className="text-sm text-muted-foreground">Belum ada visum.</p>
                        ) : (
                            <ul className="space-y-2">
                                {daftar.data.map((v) => (
                                    <li key={v.id} className="flex items-center justify-between gap-2 rounded-md border p-2">
                                        <div className="text-sm">
                                            <p className="font-medium">
                                                {v.no_surat} · {v.nama} ({v.jenis})
                                            </p>
                                            <p className="text-xs text-muted-foreground">
                                                {String(v.tanggal).slice(0, 10)}
                                                {v.no_identitas ? ` · ${v.no_identitas}` : ''}
                                                {v.hasil ? ` · ${v.hasil}` : ''}
                                            </p>
                                        </div>
                                        <div className="flex items-center gap-2">
                                            <Badge variant={statusVariant(v.status)}>{v.status}</Badge>
                                            {v.status === 'draf' && (
                                                <Button size="sm" variant="outline" onClick={() => finalkan(v.id)}>
                                                    Finalkan
                                                </Button>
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
                                        onClick={() => router.get('/forensik', { page: daftar.current_page - 1 })}
                                    >
                                        Sebelumnya
                                    </Button>
                                )}
                                {daftar.current_page < daftar.last_page && (
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        onClick={() => router.get('/forensik', { page: daftar.current_page + 1 })}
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
                        <DialogTitle>Buat Visum</DialogTitle>
                    </DialogHeader>

                    <div className="space-y-3">
                        <div>
                            <Label htmlFor="visum-nama">Nama</Label>
                            <Input
                                id="visum-nama"
                                value={nama}
                                onChange={(e) => setNama(e.target.value)}
                                className="mt-1"
                                placeholder="Nama korban / pasien"
                            />
                        </div>

                        <div className="grid grid-cols-2 gap-2">
                            <div>
                                <Label htmlFor="visum-identitas">No. Identitas</Label>
                                <Input
                                    id="visum-identitas"
                                    value={noIdentitas}
                                    onChange={(e) => setNoIdentitas(e.target.value)}
                                    className="mt-1"
                                    placeholder="Opsional"
                                />
                            </div>
                            <div>
                                <Label htmlFor="visum-tanggal">Tanggal</Label>
                                <Input
                                    id="visum-tanggal"
                                    type="date"
                                    value={tanggal}
                                    onChange={(e) => setTanggal(e.target.value)}
                                    className="mt-1"
                                />
                            </div>
                        </div>

                        <div className="grid grid-cols-2 gap-2">
                            <div>
                                <Label>Jenis</Label>
                                <Select value={jenis} onValueChange={setJenis}>
                                    <SelectTrigger className="mt-1">
                                        <SelectValue placeholder="Pilih jenis" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="hidup">Hidup</SelectItem>
                                        <SelectItem value="mati">Mati</SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                            <div>
                                <Label htmlFor="visum-surat">No. Surat</Label>
                                <Input
                                    id="visum-surat"
                                    value={noSurat}
                                    onChange={(e) => setNoSurat(e.target.value)}
                                    className="mt-1"
                                    placeholder="Otomatis bila kosong"
                                />
                            </div>
                        </div>

                        <div>
                            <Label htmlFor="visum-hasil">Hasil</Label>
                            <Textarea
                                id="visum-hasil"
                                value={hasil}
                                onChange={(e) => setHasil(e.target.value)}
                                rows={3}
                                className="mt-1"
                                placeholder="Hasil pemeriksaan (opsional)."
                            />
                        </div>
                    </div>

                    <DialogFooter>
                        <Button variant="outline" onClick={() => setDialog(false)}>Batal</Button>
                        <Button onClick={buat} disabled={nama === '' || tanggal === ''}>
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
