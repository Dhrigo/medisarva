import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Head, router, usePage } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';
import { useState } from 'react';
import { Plus } from 'lucide-react';

interface Opname {
    id: number;
    ruang: string;
    tanggal: string;
    status: string;
    catatan: string | null;
    final_pada: string | null;
}

interface PageProps {
    daftar: { data: Opname[]; last_page: number; current_page: number; total: number };
    filters: { ruang: string };
    flash?: { success?: string; error?: string };
}

const STATUS: Record<string, { label: string; varian: 'default' | 'secondary' | 'destructive' | 'outline' }> = {
    proses: { label: 'Proses', varian: 'secondary' },
    final: { label: 'Final', varian: 'default' },
    batal: { label: 'Batal', varian: 'destructive' },
};

function Index() {
    const { daftar, filters, flash } = usePage().props as unknown as PageProps;

    const [dialogTerbuka, setDialogTerbuka] = useState(false);
    const [ruang, setRuang] = useState('');
    const [catatan, setCatatan] = useState('');
    const [cari, setCari] = useState(filters.ruang || '');

    const simpan = () => {
        router.post('/gudang/opname', { ruang, catatan }, { onSuccess: () => setDialogTerbuka(false) });
    };

    const carikan = (e: React.FormEvent) => {
        e.preventDefault();
        router.get('/gudang/opname', { ruang: cari });
    };

    return (
        <>
            <Head title="Stok Opname" />

            <div className="space-y-4">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-semibold">Stok Opname</h1>
                        <p className="text-sm text-muted-foreground">
                            Selisih hitung fisik menjadi mutasi penyesuaian. Final tidak dapat dibatalkan.
                        </p>
                    </div>

                    <div className="flex gap-2">
                        <form onSubmit={carikan} className="flex gap-2">
                            <Input value={cari} onChange={(e) => setCari(e.target.value)} placeholder="Ruang" className="w-48" />
                            <Button type="submit" variant="outline">Filter</Button>
                        </form>
                        <Button onClick={() => setDialogTerbuka(true)}>
                            <Plus className="mr-2 h-4 w-4" /> Opname Baru
                        </Button>
                    </div>
                </div>

                {flash?.success && <p className="text-sm text-emerald-700">{flash.success}</p>}
                {flash?.error && <p className="text-sm text-destructive">{flash.error}</p>}

                <Card>
                    <CardContent className="pt-6">
                        {daftar.data.length === 0 ? (
                            <p className="text-sm text-muted-foreground">Belum ada opname.</p>
                        ) : (
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Ruang</TableHead>
                                        <TableHead>Tanggal</TableHead>
                                        <TableHead>Status</TableHead>
                                        <TableHead>Catatan</TableHead>
                                        <TableHead>Final</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {daftar.data.map((o) => {
                                        const status = STATUS[o.status] ?? { label: o.status, varian: 'outline' as const };

                                        return (
                                            <TableRow
                                                key={o.id}
                                                className="cursor-pointer"
                                                onClick={() => router.get(`/gudang/opname/${o.id}`)}
                                            >
                                                <TableCell>{o.ruang}</TableCell>
                                                <TableCell>{o.tanggal}</TableCell>
                                                <TableCell><Badge variant={status.varian}>{status.label}</Badge></TableCell>
                                                <TableCell className="text-sm text-muted-foreground">{o.catatan ?? '-'}</TableCell>
                                                <TableCell className="text-xs text-muted-foreground">{o.final_pada ?? '-'}</TableCell>
                                            </TableRow>
                                        );
                                    })}
                                </TableBody>
                            </Table>
                        )}
                    </CardContent>
                </Card>
            </div>

            <Dialog open={dialogTerbuka} onOpenChange={setDialogTerbuka}>
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>Opname baru</DialogTitle>
                    </DialogHeader>

                    <div className="space-y-3">
                        <div>
                            <Label htmlFor="ruang-opname">Ruang</Label>
                            <Input id="ruang-opname" value={ruang} onChange={(e) => setRuang(e.target.value)} className="mt-1" />
                        </div>
                        <div>
                            <Label htmlFor="catatan-opname">Catatan</Label>
                            <Textarea
                                id="catatan-opname"
                                value={catatan}
                                onChange={(e) => setCatatan(e.target.value)}
                                rows={3}
                                className="mt-1"
                            />
                        </div>
                    </div>

                    <DialogFooter>
                        <Button variant="outline" onClick={() => setDialogTerbuka(false)}>Batal</Button>
                        <Button onClick={simpan} disabled={ruang.trim() === ''}>Buat Opname</Button>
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