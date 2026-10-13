import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Textarea } from '@/components/ui/textarea';
import { Head, router, usePage } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';
import { CheckCircle2, ClipboardList } from 'lucide-react';
import { useState } from 'react';

interface Stok {
    id: number;
    stok: number;
    nama_barang: string;
    kode_barang: string;
    ruang: string;
    batch: string | null;
    masa_berlaku: string | null;
}

interface Opname {
    id: number;
    ruang: string;
    tanggal: string;
    status: string;
    catatan: string | null;
    final_oleh: number | null;
    final_pada: string | null;
}

interface PageProps {
    opname: Opname;
    barang: Stok[];
    flash?: { success?: string; error?: string };
}

function Show() {
    const { opname, barang, flash } = usePage().props as unknown as PageProps;

    const [hasil, setHasil] = useState<Record<number, string>>({});
    const [catatan, setCatatan] = useState('');

    const sudahFinal = opname.status === 'final';

    const finalkan = () => {
        const daftar = Object.entries(hasil)
            .filter(([, nilai]) => nilai !== '')
            .map(([stokId, nilai]) => ({ gudang_stok_id: Number(stokId), qty_hasil: Number(nilai) }));

        if (daftar.length === 0) {
            alert('Isi minimal satu hasil hitung.');
            return;
        }

        router.post(`/gudang/opname/${opname.id}/final`, { hasil: daftar }, { preserveScroll: true });
    };

    const batalkan = () => {
        if (catatan.trim().length < 5) {
            alert('Alasan pembatalan minimal 5 karakter.');
            return;
        }

        router.post(`/gudang/opname/${opname.id}/batal`, { alasan: catatan }, { preserveScroll: true });
    };

    const selisih = (stok: Stok): number | null => {
        const ketikan = hasil[stok.id];
        if (ketikan === undefined || ketikan === '') return null;

        return Number(ketikan) - stok.stok;
    };

    const jumlahSelisih = Object.entries(hasil).filter(([, v]) => v !== '').length;

    return (
        <>
            <Head title={`Opname #${opname.id}`} />

            <div className="space-y-4">
                <div>
                    <h1 className="flex items-center gap-2 text-2xl font-semibold">
                        <ClipboardList className="h-6 w-6" />
                        Opname #{opname.id} · {opname.ruang}
                    </h1>
                    <p className="text-sm text-muted-foreground">Tanggal {opname.tanggal} · Selisih fisik menjadi mutasi penyesuaian stok.</p>
                </div>

                {flash?.success && <p className="text-sm text-emerald-700">{flash.success}</p>}
                {flash?.error && <p className="text-sm text-destructive">{flash.error}</p>}

                <Card>
                    <CardHeader className="flex flex-row items-center justify-between">
                        <CardTitle className="text-base">Hitung fisik</CardTitle>
                        <Badge variant={opname.status === 'final' ? 'default' : 'secondary'}>{opname.status}</Badge>
                    </CardHeader>
                    <CardContent className="pt-6">
                        {sudahFinal ? (
                            <p className="text-sm text-muted-foreground">
                                Opname sudah final dan tidak dapat diubah. Lihat mutasi penyesuaian pada ledger masing-masing barang.
                            </p>
                        ) : (
                            <>
                                <Table>
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead>Barang</TableHead>
                                            <TableHead>Batch</TableHead>
                                            <TableHead>Berlaku</TableHead>
                                            <TableHead>Sistem</TableHead>
                                            <TableHead>Fisik</TableHead>
                                            <TableHead>Selisih</TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {barang.map((s) => {
                                            const sel = selisih(s);

                                            return (
                                                <TableRow key={s.id}>
                                                    <TableCell>
                                                        {s.nama_barang}
                                                        <span className="block font-mono text-xs text-muted-foreground">{s.kode_barang}</span>
                                                    </TableCell>
                                                    <TableCell className="font-mono text-xs">{s.batch ?? '-'}</TableCell>
                                                    <TableCell className="font-mono text-xs">{s.masa_berlaku ?? '-'}</TableCell>
                                                    <TableCell className="font-mono">{s.stok}</TableCell>
                                                    <TableCell>
                                                        <Input
                                                            type="number"
                                                            step="any"
                                                            min={0}
                                                            value={hasil[s.id] ?? ''}
                                                            onChange={(e) => setHasil((prev) => ({ ...prev, [s.id]: e.target.value }))}
                                                            className="w-24"
                                                        />
                                                    </TableCell>
                                                    <TableCell className="font-mono">
                                                        {sel !== null ? (
                                                            sel === 0 ? (
                                                                <span className="text-muted-foreground">cocok</span>
                                                            ) : sel > 0 ? (
                                                                <span className="text-emerald-700">+{sel}</span>
                                                            ) : (
                                                                <span className="text-red-600">{sel}</span>
                                                            )
                                                        ) : (
                                                            '-'
                                                        )}
                                                    </TableCell>
                                                </TableRow>
                                            );
                                        })}
                                    </TableBody>
                                </Table>

                                <div className="mt-4 flex flex-wrap items-end justify-between gap-3">
                                    <p className="text-sm text-muted-foreground">{jumlahSelisih} baris hasil diisi.</p>

                                    <div className="flex flex-wrap gap-2">
                                        <Button onClick={finalkan} disabled={jumlahSelisih === 0}>
                                            <CheckCircle2 className="mr-2 h-4 w-4" />
                                            Finalkan ({jumlahSelisih} selisih)
                                        </Button>
                                    </div>
                                </div>

                                <div className="mt-4 space-y-2 border-t pt-4">
                                    <Label htmlFor="catatan-batal">Catatan pembatalan (opsional)</Label>
                                    <Textarea
                                        id="catatan-batal"
                                        value={catatan}
                                        onChange={(e) => setCatatan(e.target.value)}
                                        rows={2}
                                        placeholder="Alasan bila ingin membatalkan opname ini."
                                    />
                                    <Button variant="destructive" onClick={batalkan} disabled={catatan.trim().length < 5}>
                                        Batalkan Opname
                                    </Button>
                                </div>
                            </>
                        )}
                    </CardContent>
                </Card>
            </div>
        </>
    );
}


export default function BungkusShow(props: Record<string, unknown>): React.JSX.Element {
    const isi = Show();
    return (
            <AppLayout>
                <div className="flex h-full min-0 flex-1 flex-col gap-4 p-4">
                    {isi}
                </div>
            </AppLayout>
        );
}