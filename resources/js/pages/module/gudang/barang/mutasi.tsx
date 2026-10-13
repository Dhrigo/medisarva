import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Head, Link, usePage } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';
import { ArrowLeft, ArrowRight } from 'lucide-react';

interface Mutasi {
    id: number;
    tipe: string;
    qty: number;
    qty_sebelum: number;
    qty_sesudah: number;
    catatan: string | null;
    referensi_tipe: string | null;
    referensi_id: number | null;
    dibalik_oleh: number | null;
    stok?: { ruang: string | null; batch: string | null; masa_berlaku: string | null } | null;
}

interface Barang {
    id: number;
    kode: string;
    nama: string;
}

interface PageProps {
    barang: Barang;
    mutasi: { data: Mutasi[]; last_page: number; current_page: number; total: number; from: number | null; to: number | null };
}

const TIPE: Record<string, { label: string; warna: string }> = {
    masuk: { label: 'Masuk', warna: 'bg-emerald-100 text-emerald-800' },
    keluar: { label: 'Keluar', warna: 'bg-blue-100 text-blue-800' },
    penyesuaian: { label: 'Penyesuaian', warna: 'bg-amber-100 text-amber-800' },
};

function Mutasi() {
    const { barang, mutasi } = usePage().props as unknown as PageProps;

    return (
        <>
            <Head title={`Mutasi ${barang.kode}`} />

            <div className="space-y-4">
                <Button variant="ghost" asChild>
                    <Link href="/gudang/barang">
                        <ArrowLeft className="mr-2 h-4 w-4" />
                        Kembali
                    </Link>
                </Button>

                <div>
                    <h1 className="text-2xl font-semibold">
                        {barang.nama} <span className="font-mono text-muted-foreground">({barang.kode})</span>
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Ledger immutable: setiap mutasi tercatat dengan qty sebelum dan sesudah.
                    </p>
                </div>

                <Card>
                    <CardContent className="pt-6">
                        {mutasi.data.length === 0 ? (
                            <p className="text-sm text-muted-foreground">Belum ada mutasi.</p>
                        ) : (
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Tipe</TableHead>
                                        <TableHead>Ruang</TableHead>
                                        <TableHead>Batch</TableHead>
                                        <TableHead>Masa Berlaku</TableHead>
                                        <TableHead>Sebelum</TableHead>
                                        <TableHead>Qty</TableHead>
                                        <TableHead>Sesudah</TableHead>
                                        <TableHead>Referensi</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {mutasi.data.map((m) => {
                                        const info = TIPE[m.tipe] ?? { label: m.tipe, warna: '' };
                                        const sudahDibalik = m.dibalik_oleh !== null;

                                        return (
                                            <TableRow key={m.id} className={sudahDibalik ? 'opacity-60' : undefined}>
                                                <TableCell>
                                                    <Badge className={info.warna}>
                                                        {sudahDibalik ? (
                                                            <>
                                                                <ArrowRight className="h-3 w-3 mr-1" />
                                                                dibalik
                                                            </>
                                                        ) : (
                                                            info.label
                                                        )}
                                                    </Badge>
                                                </TableCell>
                                                <TableCell>{m.stok?.ruang ?? '-'}</TableCell>
                                                <TableCell className="font-mono text-xs">{m.stok?.batch ?? '-'}</TableCell>
                                                <TableCell className="font-mono text-xs">{m.stok?.masa_berlaku ?? '-'}</TableCell>
                                                <TableCell className="font-mono">{m.qty_sebelum}</TableCell>
                                                <TableCell className="font-mono">{m.qty}</TableCell>
                                                <TableCell className="font-mono font-semibold">{m.qty_sesudah}</TableCell>
                                                <TableCell className="text-xs text-muted-foreground">
                                                    {m.referensi_tipe ?? '-'}{m.referensi_id ? `#${m.referensi_id}` : ''}
                                                    {m.catatan ? ` · ${m.catatan}` : ''}
                                                </TableCell>
                                            </TableRow>
                                        );
                                    })}
                                </TableBody>
                            </Table>
                        )}
                    </CardContent>
                </Card>
            </div>
        </>
    );
}


export default function BungkusMutasi(props: Record<string, unknown>): React.JSX.Element {
    const isi = Mutasi();
    return (
            <AppLayout>
                <div className="flex h-full min-0 flex-1 flex-col gap-4 p-4">
                    {isi}
                </div>
            </AppLayout>
        );
}