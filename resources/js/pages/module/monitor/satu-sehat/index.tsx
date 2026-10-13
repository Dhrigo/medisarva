import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { Head, router, usePage } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';

interface Entri {
    id: number;
    resource: string;
    kunci_lokal: string;
    ref_id: string | null;
    status_request: string;
    kode_http: number | null;
    percobaan: number;
    kirim_pada: string | null;
}

interface PageProps {
    entri: { data: Entri[]; total: number };
    ringkasan: { menunggu: number; selesai: number; gagal_permanen: number };
    flash?: { success?: string; error?: string };
}

function Index() {
    const { entri, ringkasan, flash } = usePage().props as unknown as PageProps;

    const warna = (s: string) => (s === 'selesai' ? 'default' : s === 'gagal_permanen' ? 'destructive' : 'outline');

    return (
        <div className="space-y-4 p-4">
            <Head title="Antrean Satu Sehat" />

            {flash?.success && <div className="rounded-md border border-green-200 bg-green-50 p-2 text-sm">{flash.success}</div>}
            {flash?.error && <div className="rounded-md border border-red-200 bg-red-50 p-2 text-sm">{flash.error}</div>}

            <div className="grid gap-3 md:grid-cols-3">
                <Card><CardContent className="p-4 text-center">
                    <p className="text-sm text-muted-foreground">Menunggu</p>
                    <p className="text-2xl font-bold">{ringkasan.menunggu}</p>
                </CardContent></Card>
                <Card><CardContent className="p-4 text-center">
                    <p className="text-sm text-muted-foreground">Selesai</p>
                    <p className="text-2xl font-bold">{ringkasan.selesai}</p>
                </CardContent></Card>
                <Card><CardContent className="p-4 text-center">
                    <p className="text-sm text-muted-foreground">Gagal permanen</p>
                    <p className="text-2xl font-bold">{ringkasan.gagal_permanen}</p>
                </CardContent></Card>
            </div>

            <Card>
                <CardHeader>
                    <CardTitle>Antrean sinkron FHIR</CardTitle>
                </CardHeader>
                <CardContent>
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Resource</TableHead>
                                <TableHead>Kunci lokal</TableHead>
                                <TableHead>Ref Satu Sehat</TableHead>
                                <TableHead>Status</TableHead>
                                <TableHead>Token Percobaan</TableHead>
                                <TableHead>Tindak</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {entri.data.map((e) => (
                                <TableRow key={e.id}>
                                    <TableCell><Badge variant="outline">{e.resource}</Badge></TableCell>
                                    <TableCell className="font-mono text-xs">{e.kunci_lokal}</TableCell>
                                    <TableCell className="font-mono text-xs">{e.ref_id ?? '—'}</TableCell>
                                    <TableCell>
                                        <Badge variant={warna(e.status_request)}>{e.status_request}</Badge>
                                    </TableCell>
                                    <TableCell>
                                        {e.percobaan}× {e.kode_http !== null && <span className="text-muted-foreground">(HTTP {e.kode_http})</span>}
                                    </TableCell>
                                    <TableCell>
                                        {e.status_request === 'menunggu' && (
                                            <Button variant="outline" onClick={() => router.post(`/satu-sehat/antrean/${e.id}/kirim`, {}, { preserveScroll: true })}>
                                                Kirim
                                            </Button>
                                        )}
                                    </TableCell>
                                </TableRow>
                            ))}
                            {entri.data.length === 0 && (
                                <TableRow>
                                    <TableCell colSpan={6} className="text-muted-foreground text-center">
                                        Antrean kosong — entri muncul saat modul mengirim data.
                                    </TableCell>
                                </TableRow>
                            )}
                        </TableBody>
                    </Table>
                </CardContent>
            </Card>
        </div>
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