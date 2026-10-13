import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Head, Link, router, usePage } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';
import { Pill, Plus } from 'lucide-react';

interface Resep {
    id: number;
    tanggal: string;
    formularium: number;
    status: string;
    pasien: { nama: string; no_rm: string } | null;
    items: Array<{ id: number; kode_barang: string; qty: number }>;
}

interface PageProps {
    reseps: { data: Resep[]; last_page: number; current_page: number; from: number | null; to: number | null; total: number };
    filters: { status: string; episode_id: number };
    flash?: { success?: string; error?: string; peringatan?: Array<{ label: string; pesan: string }> };
}

const STATUS: Record<string, { label: string; varian: 'default' | 'secondary' | 'destructive' | 'outline' }> = {
    draf: { label: 'Draf', varian: 'secondary' },
    diverifikasi: { label: 'Diverifikasi', varian: 'default' },
    dibatalkan: { label: 'Dibatalkan', varian: 'destructive' },
};

function Index() {
    const { reseps, filters, flash } = usePage().props as unknown as PageProps;
    const resep = reseps ?? { data: [], last_page: 1, current_page: 1, from: 0, to: 0, total: 0 };

    return (
        <>
            <Head title="Daftar Resep" />

            <div className="space-y-4">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="flex items-center gap-2 text-2xl font-semibold">
                            <Pill className="h-6 w-6" />
                            Resep
                        </h1>
                        <p className="text-sm text-muted-foreground">Resep yang menunggu dan sudah melewati verifikasi keselamatan obat</p>
                    </div>

                    <Button asChild>
                        <Link href="/apotek/resep/create">
                            <Plus className="mr-2 h-4 w-4" />
                            Resep Baru
                        </Link>
                    </Button>
                </div>

                {flash?.success && <p className="text-sm text-emerald-700">{flash.success}</p>}
                {flash?.error && <p className="text-sm text-destructive">{flash.error}</p>}

                {flash?.peringatan && flash.peringatan.length > 0 && (
                    <Card className="border-amber-300 bg-amber-50">
                        <CardContent className="space-y-1 pt-6 text-sm text-amber-900">
                            <p className="font-semibold">Peringatan keselamatan obat</p>
                            <ul className="list-disc pl-5">
                                {flash.peringatan.map((p) => (
                                    <li key={p.label}>
                                        <span className="font-medium">{p.label}</span> — {p.pesan}
                                    </li>
                                ))}
                            </ul>
                        </CardContent>
                    </Card>
                )}

                {resep.data.length === 0 ? (
                    <Card>
                        <CardContent className="pt-6 text-sm text-muted-foreground">Belum ada resep.</CardContent>
                    </Card>
                ) : (
                    <Card>
                        <CardContent className="pt-6">
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>ID</TableHead>
                                        <TableHead>Pasien</TableHead>
                                        <TableHead>Tanggal</TableHead>
                                        <TableHead>Item</TableHead>
                                        <TableHead>Formularium</TableHead>
                                        <TableHead>Status</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {resep.data.map((baris) => {
                                        const status = STATUS[baris.status] ?? {
                                            label: baris.status,
                                            varian: 'outline' as const,
                                        };

                                        return (
                                            <TableRow
                                                key={baris.id}
                                                className="cursor-pointer"
                                                onClick={() => router.get(`/apotek/resep/${baris.id}`)}
                                            >
                                                <TableCell className="font-mono">#{baris.id}</TableCell>
                                                <TableCell>
                                                    {baris.pasien?.nama ?? '-'}
                                                    <span className="block text-xs text-muted-foreground">{baris.pasien?.no_rm ?? '-'}</span>
                                                </TableCell>
                                                <TableCell>{baris.tanggal}</TableCell>
                                                <TableCell>{baris.items.length}</TableCell>
                                                <TableCell>{baris.formularium}</TableCell>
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

                {resep.last_page > 1 && (
                    <div className="flex items-center justify-between text-sm text-muted-foreground">
                        <span>
                            Menampilkan {resep.from ?? 0}–{resep.to ?? 0} dari {resep.total} resep
                        </span>
                        <div className="flex gap-2">
                            <Button
                                variant="outline"
                                size="sm"
                                disabled={resep.current_page <= 1}
                                onClick={() =>
                                    router.get('/apotek/resep', {
                                        status: filters.status,
                                        page: resep.current_page - 1,
                                    })
                                }
                            >
                                Sebelumnya
                            </Button>
                            <Button
                                variant="outline"
                                size="sm"
                                disabled={resep.current_page >= resep.last_page}
                                onClick={() =>
                                    router.get('/apotek/resep', {
                                        status: filters.status,
                                        page: resep.current_page + 1,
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