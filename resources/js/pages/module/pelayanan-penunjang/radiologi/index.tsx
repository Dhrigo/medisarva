import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Head, Link, router, usePage } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';
import { AlertTriangle, Plus, ScanLine } from 'lucide-react';

interface Order {
    id: number;
    tanggal: string;
    modality: string | null;
    prioritas: string;
    status: string;
    target_baca: string | null;
    hamil: boolean;
    pasien: { nama: string; no_rm: string } | null;
    items: Array<{ id: number; nama_pemeriksaan: string }>;
}

interface PageProps {
    orders: {
        data: Order[];
        last_page: number;
        current_page: number;
        from: number | null;
        to: number | null;
        total: number;
    };
    filters: { status: string; prioritas: string; episode_id: number };
    antreanTerlambat: number;
    flash?: { success?: string; error?: string };
}

const STATUS: Record<string, { label: string; varian: 'default' | 'secondary' | 'destructive' | 'outline' }> = {
    draf: { label: 'Draf', varian: 'secondary' },
    diverifikasi: { label: 'Menunggu Dibaca', varian: 'default' },
    selesai_dibaca: { label: 'Selesai', varian: 'outline' },
    dibatalkan: { label: 'Dibatalkan', varian: 'destructive' },
};

const PRIORITAS: Record<string, { label: string; warna: string }> = {
    rutin: { label: 'Rutin', warna: 'text-muted-foreground' },
    segera: { label: 'Segera', warna: 'font-semibold text-amber-700' },
    darurat: { label: 'Darurat', warna: 'font-semibold text-red-700' },
};

function Index() {
    const { orders, filters, antreanTerlambat } = usePage().props as unknown as PageProps;

    return (
        <>
            <Head title="Order Radiologi" />

            <div className="space-y-4">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="flex items-center gap-2 text-2xl font-semibold">
                            <ScanLine className="h-6 w-6" />
                            Radiologi
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Order pemeriksaan dan antrean baca radiolog
                        </p>
                    </div>

                    <Button asChild>
                        <Link href="/pelayanan-penunjang/radiologi/create">
                            <Plus className="mr-2 h-4 w-4" />
                            Order Baru
                        </Link>
                    </Button>
                </div>

                {antreanTerlambat > 0 && (
                    <Card className="border-red-300 bg-red-50">
                        <CardContent className="flex items-center gap-2 pt-6 text-sm text-red-800">
                            <AlertTriangle className="h-5 w-5" />
                            <span>
                                {antreanTerlambat} order melewati batas baca menurut prioritasnya.
                            </span>
                        </CardContent>
                    </Card>
                )}

                {orders.data.length === 0 ? (
                    <Card>
                        <CardContent className="pt-6 text-sm text-muted-foreground">Belum ada order.</CardContent>
                    </Card>
                ) : (
                    <Card>
                        <CardContent className="pt-6">
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>ID</TableHead>
                                        <TableHead>Pasien</TableHead>
                                        <TableHead>Pemeriksaan</TableHead>
                                        <TableHead>Prioritas</TableHead>
                                        <TableHead>Status</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {orders.data.map((baris) => {
                                        const status = STATUS[baris.status] ?? {
                                            label: baris.status,
                                            varian: 'outline' as const,
                                        };
                                        const prioritas = PRIORITAS[baris.prioritas] ?? {
                                            label: baris.prioritas,
                                            warna: '',
                                        };

                                        return (
                                            <TableRow
                                                key={baris.id}
                                                className="cursor-pointer"
                                                onClick={() => router.get(`/pelayanan-penunjang/radiologi/${baris.id}`)}
                                            >
                                                <TableCell className="font-mono">#{baris.id}</TableCell>
                                                <TableCell>
                                                    {baris.pasien?.nama ?? '-'}
                                                    <span className="block text-xs text-muted-foreground">
                                                        {baris.pasien?.no_rm ?? '-'}
                                                    </span>
                                                </TableCell>
                                                <TableCell>
                                                    {baris.items.map((i) => i.nama_pemeriksaan).join(', ')}
                                                </TableCell>
                                                <TableCell className={prioritas.warna}>{prioritas.label}</TableCell>
                                                <TableCell>
                                                    <Badge variant={status.varian}>{status.label}</Badge>
                                                </TableCell>
                                            </TableRow>
                                        );
                                    })}
                                </TableBody>
                            </Table>
                        </CardContent>
                    </Card>
                )}

                {orders.last_page > 1 && (
                    <div className="flex items-center justify-between text-sm text-muted-foreground">
                        <span>
                            Menampilkan {orders.from ?? 0}–{orders.to ?? 0} dari {orders.total} order
                        </span>
                        <div className="flex gap-2">
                            <Button
                                variant="outline"
                                size="sm"
                                disabled={orders.current_page <= 1}
                                onClick={() =>
                                    router.get('/pelayanan-penunjang/radiologi', {
                                        ...filters,
                                        page: orders.current_page - 1,
                                    })
                                }
                            >
                                Sebelumnya
                            </Button>
                            <Button
                                variant="outline"
                                size="sm"
                                disabled={orders.current_page >= orders.last_page}
                                onClick={() =>
                                    router.get('/pelayanan-penunjang/radiologi', {
                                        ...filters,
                                        page: orders.current_page + 1,
                                    })
                                }
                            >
                                Berikutnya
                            </Button>
                        </div>
                    </div>
                )}
            </div>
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