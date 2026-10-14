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
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import AppLayout from '@/layouts/app-layout';
import { Head, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { ClipboardList, Send } from 'lucide-react';

interface Laporan {
    id: number;
    jenis: string;
    periode: string;
    payload: Record<string, unknown> | null;
    status: string;
    response: string | null;
    created_at: string | null;
}

interface Indikator {
    id: number;
    tanggal: string;
    total_bed: number;
    terisi: number;
    bor: number | null;
}

interface Paginated<T> {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
}

interface PageProps {
    daftar: Paginated<Laporan>;
    indikatorTerakhir: Indikator | null;
    flash?: { success?: string; error?: string };
}

const JENIS = ['RL1', 'RL2', 'RL3', 'RL4', 'RL5'];

function statusVariant(status: string): 'default' | 'secondary' | 'destructive' | 'outline' {
    if (status === 'terkirim') return 'default';
    if (status === 'gagal') return 'destructive';
    if (status === 'menunggu') return 'secondary';
    return 'outline';
}

function Index() {
    const { daftar, indikatorTerakhir, flash } = usePage().props as unknown as PageProps;

    const [terbuka, setTerbuka] = useState(false);
    const [jenis, setJenis] = useState('RL3');
    const [periode, setPeriode] = useState('');

    const susun = () => {
        if (periode === '') return;
        router.post('/sirs', { jenis, periode }, { onSuccess: () => setTerbuka(false) });
    };

    const kirim = (id: number) => {
        router.post(`/sirs/${id}/kirim`);
    };

    const keHalaman = (page: number) => {
        router.get('/sirs', { page }, { preserveState: true, preserveScroll: true });
    };

    const baris = daftar?.data ?? [];

    return (
        <>
            <Head title="Pelaporan SIRS" />

            <div className="space-y-4">
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h1 className="flex items-center gap-2 text-2xl font-semibold">
                            <ClipboardList className="h-6 w-6" />
                            Pelaporan SIRS
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Susun RL1&ndash;RL5 per periode bulanan. Penyusunan idempoten per jenis + periode.
                            {indikatorTerakhir
                                ? ` BOR terakhir ${Number(indikatorTerakhir.bor ?? 0).toFixed(2)}% (${indikatorTerakhir.tanggal}).`
                                : ' Belum ada indikator hunian.'}
                        </p>
                    </div>
                    <Button onClick={() => setTerbuka(true)}>Susun Laporan</Button>
                </div>

                {flash?.success && <p className="text-sm text-emerald-700">{flash.success}</p>}
                {flash?.error && <p className="text-sm text-destructive">{flash.error}</p>}

                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">Antrean Laporan</CardTitle>
                    </CardHeader>
                    <CardContent className="pt-6">
                        {baris.length === 0 ? (
                            <p className="text-sm text-muted-foreground">Belum ada laporan disusun.</p>
                        ) : (
                            <div className="overflow-x-auto">
                                <table className="w-full border-collapse border">
                                    <thead>
                                        <tr className="border-b bg-muted/40">
                                            <th className="border p-2 text-center text-sm font-semibold">Jenis</th>
                                            <th className="border p-2 text-center text-sm font-semibold">Periode</th>
                                            <th className="border p-2 text-center text-sm font-semibold">Bed</th>
                                            <th className="border p-2 text-center text-sm font-semibold">Terisi</th>
                                            <th className="border p-2 text-center text-sm font-semibold">Status</th>
                                            <th className="border p-2 text-center text-sm font-semibold">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {baris.map((l) => (
                                            <tr key={l.id} className="border-b hover:bg-muted/20">
                                                <td className="border p-2 text-center text-sm font-medium">{l.jenis}</td>
                                                <td className="border p-2 text-center text-sm">{l.periode}</td>
                                                <td className="border p-2 text-center text-sm">
                                                    {String((l.payload as { total_bed?: number } | null)?.total_bed ?? '-')}
                                                </td>
                                                <td className="border p-2 text-center text-sm">
                                                    {String((l.payload as { terisi?: number } | null)?.terisi ?? '-')}
                                                </td>
                                                <td className="border p-2 text-center text-sm">
                                                    <Badge variant={statusVariant(l.status)}>{l.status}</Badge>
                                                </td>
                                                <td className="border p-2 text-center text-sm">
                                                    <Button
                                                        size="sm"
                                                        variant="outline"
                                                        onClick={() => kirim(l.id)}
                                                        disabled={l.status === 'terkirim'}
                                                    >
                                                        <Send className="mr-1 h-3 w-3" />
                                                        Kirim
                                                    </Button>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}

                        {(daftar?.last_page ?? 1) > 1 && (
                            <div className="mt-4 flex items-center justify-between border-t pt-4">
                                <p className="text-sm text-muted-foreground">
                                    Halaman {daftar.current_page} dari {daftar.last_page} ({daftar.total} laporan)
                                </p>
                                <div className="flex items-center gap-2">
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        onClick={() => keHalaman(daftar.current_page - 1)}
                                        disabled={daftar.current_page <= 1}
                                    >
                                        Sebelumnya
                                    </Button>
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        onClick={() => keHalaman(daftar.current_page + 1)}
                                        disabled={daftar.current_page >= daftar.last_page}
                                    >
                                        Berikutnya
                                    </Button>
                                </div>
                            </div>
                        )}
                    </CardContent>
                </Card>
            </div>

            <Dialog open={terbuka} onOpenChange={(v) => !v && setTerbuka(false)}>
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>Susun Laporan SIRS</DialogTitle>
                    </DialogHeader>

                    <div className="space-y-3">
                        <div>
                            <Label>Jenis laporan</Label>
                            <Select value={jenis} onValueChange={setJenis}>
                                <SelectTrigger className="mt-1">
                                    <SelectValue placeholder="Pilih jenis" />
                                </SelectTrigger>
                                <SelectContent>
                                    {JENIS.map((j) => (
                                        <SelectItem key={j} value={j}>
                                            {j}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>
                        <div>
                            <Label htmlFor="periode">Periode</Label>
                            <Input
                                id="periode"
                                type="month"
                                value={periode}
                                onChange={(e) => setPeriode(e.target.value)}
                                className="mt-1"
                            />
                        </div>
                    </div>

                    <DialogFooter>
                        <Button variant="outline" onClick={() => setTerbuka(false)}>
                            Batal
                        </Button>
                        <Button onClick={susun} disabled={periode === ''}>
                            Susun
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}

export default function BungkusIndex(props: Record<string, unknown>): React.JSX.Element {
    void props;
    const isi = Index();
    return (
        <AppLayout>
            <div className="flex h-full min-0 flex-1 flex-col gap-4 p-4">{isi}</div>
        </AppLayout>
    );
}
