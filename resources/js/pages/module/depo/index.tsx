import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { type BreadcrumbItem } from '@/types';
import { Head, router, usePage } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';
import { useState } from 'react';
import { PackagePlus, Send } from 'lucide-react';

interface Stok {
    id: number;
    kode_barang: string;
    nama_barang: string;
    satuan: string;
    qty: number;
}

interface Depo {
    id: number;
    kode: string;
    nama: string;
    ruang: string | null;
    aktif: boolean;
    stoks: Stok[];
}

interface PageProps {
    daftar?: {
        data: Depo[];
        links?: { url: string | null; label: string; active: boolean }[];
    };
    flash?: { success?: string; error?: string };
}

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Depo Farmasi', href: '/depo' },
];

function Index() {
    const { daftar, flash } = usePage().props as unknown as PageProps;
    const baris = daftar?.data ?? [];

    const [dialogDepo, setDialogDepo] = useState(false);
    const [formDepo, setFormDepo] = useState({ kode: '', nama: '', ruang: '' });

    const [dialogStok, setDialogStok] = useState<number | null>(null);
    const [formStok, setFormStok] = useState({ kode_barang: '', nama_barang: '', satuan: 'pcs', qty: '' });

    const [dialogDistribusi, setDialogDistribusi] = useState<number | null>(null);
    const [formDistribusi, setFormDistribusi] = useState({ kode_barang: '', qty: '', no_rawat: '' });

    const simpanDepo = () => {
        if (formDepo.kode.trim() === '' || formDepo.nama.trim() === '') return;

        router.post('/depo', formDepo, { onSuccess: () => { setDialogDepo(false); setFormDepo({ kode: '', nama: '', ruang: '' }); } });
    };

    const simpanStok = () => {
        if (dialogStok === null || formStok.kode_barang.trim() === '' || Number(formStok.qty) <= 0) return;

        router.post(`/depo/${dialogStok}/stok`, { ...formStok, qty: Number(formStok.qty) }, {
            onSuccess: () => { setDialogStok(null); setFormStok({ kode_barang: '', nama_barang: '', satuan: 'pcs', qty: '' }); },
        });
    };

    const kirimDistribusi = () => {
        if (dialogDistribusi === null || formDistribusi.kode_barang.trim() === '' || Number(formDistribusi.qty) <= 0) return;

        router.post(`/depo/${dialogDistribusi}/distribusi`, { ...formDistribusi, qty: Number(formDistribusi.qty) }, {
            onSuccess: () => { setDialogDistribusi(null); setFormDistribusi({ kode_barang: '', qty: '', no_rawat: '' }); },
        });
    };

    return (
        <>
            <Head title="Depo Farmasi" />

            <div className="space-y-4">
                <div className="flex items-center justify-between">
                    <div>
                        <h1 className="text-2xl font-semibold">Depo Farmasi</h1>
                        <p className="text-sm text-muted-foreground">
                            Stok milik depo sendiri; distribusi bersifat keluar dari depo.
                        </p>
                    </div>
                    <Button onClick={() => setDialogDepo(true)}>Tambah Depo</Button>
                </div>

                {flash?.success && <p className="text-sm text-emerald-700">{flash.success}</p>}
                {flash?.error && <p className="text-sm text-destructive">{flash.error}</p>}

                {baris.length === 0 ? (
                    <Card>
                        <CardContent className="pt-6">
                            <p className="text-center text-sm text-muted-foreground">Belum ada depo terdaftar.</p>
                        </CardContent>
                    </Card>
                ) : baris.map((depo) => (
                    <Card key={depo.id}>
                        <CardHeader>
                            <div className="flex items-center justify-between">
                                <div>
                                    <CardTitle className="text-base">{depo.nama}</CardTitle>
                                    <CardDescription>
                                        {depo.kode}{depo.ruang ? ` · ${depo.ruang}` : ''}
                                    </CardDescription>
                                </div>
                                <div className="flex items-center gap-2">
                                    <Badge variant={depo.aktif ? 'default' : 'outline'}>
                                        {depo.aktif ? 'Aktif' : 'Nonaktif'}
                                    </Badge>
                                    <Button size="sm" variant="outline" onClick={() => setDialogStok(depo.id)}>
                                        <PackagePlus className="h-4 w-4" /> Stok
                                    </Button>
                                    <Button size="sm" variant="outline" onClick={() => setDialogDistribusi(depo.id)}>
                                        <Send className="h-4 w-4" /> Distribusi
                                    </Button>
                                </div>
                            </div>
                        </CardHeader>
                        <CardContent>
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Kode</TableHead>
                                        <TableHead>Nama barang</TableHead>
                                        <TableHead>Satuan</TableHead>
                                        <TableHead className="text-right">Qty</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {depo.stoks.length ? depo.stoks.map((s) => (
                                        <TableRow key={s.id}>
                                            <TableCell>{s.kode_barang}</TableCell>
                                            <TableCell>{s.nama_barang}</TableCell>
                                            <TableCell>{s.satuan}</TableCell>
                                            <TableCell className="text-right">{Number(s.qty).toLocaleString('id-ID')}</TableCell>
                                        </TableRow>
                                    )) : (
                                        <TableRow>
                                            <TableCell colSpan={4} className="text-center text-muted-foreground">
                                                Belum ada stok.
                                            </TableCell>
                                        </TableRow>
                                    )}
                                </TableBody>
                            </Table>
                        </CardContent>
                    </Card>
                ))}
            </div>

            <Dialog open={dialogDepo} onOpenChange={(v) => !v && setDialogDepo(false)}>
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>Tambah Depo</DialogTitle>
                    </DialogHeader>
                    <div className="space-y-3">
                        <div>
                            <Label htmlFor="depo-kode">Kode</Label>
                            <Input id="depo-kode" value={formDepo.kode} onChange={(e) => setFormDepo({ ...formDepo, kode: e.target.value })} maxLength={20} className="mt-1" />
                        </div>
                        <div>
                            <Label htmlFor="depo-nama">Nama</Label>
                            <Input id="depo-nama" value={formDepo.nama} onChange={(e) => setFormDepo({ ...formDepo, nama: e.target.value })} maxLength={120} className="mt-1" />
                        </div>
                        <div>
                            <Label htmlFor="depo-ruang">Ruang</Label>
                            <Input id="depo-ruang" value={formDepo.ruang} onChange={(e) => setFormDepo({ ...formDepo, ruang: e.target.value })} maxLength={100} className="mt-1" />
                        </div>
                    </div>
                    <DialogFooter>
                        <Button variant="outline" onClick={() => setDialogDepo(false)}>Batal</Button>
                        <Button onClick={simpanDepo} disabled={formDepo.kode.trim() === '' || formDepo.nama.trim() === ''}>Simpan</Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>

            <Dialog open={dialogStok !== null} onOpenChange={(v) => !v && setDialogStok(null)}>
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>Tambah Stok</DialogTitle>
                    </DialogHeader>
                    <div className="space-y-3">
                        <div>
                            <Label htmlFor="stok-kode">Kode barang</Label>
                            <Input id="stok-kode" value={formStok.kode_barang} onChange={(e) => setFormStok({ ...formStok, kode_barang: e.target.value })} maxLength={50} className="mt-1" />
                        </div>
                        <div>
                            <Label htmlFor="stok-nama">Nama barang</Label>
                            <Input id="stok-nama" value={formStok.nama_barang} onChange={(e) => setFormStok({ ...formStok, nama_barang: e.target.value })} maxLength={150} className="mt-1" />
                        </div>
                        <div className="grid grid-cols-2 gap-3">
                            <div>
                                <Label htmlFor="stok-satuan">Satuan</Label>
                                <Input id="stok-satuan" value={formStok.satuan} onChange={(e) => setFormStok({ ...formStok, satuan: e.target.value })} maxLength={20} className="mt-1" />
                            </div>
                            <div>
                                <Label htmlFor="stok-qty">Qty</Label>
                                <Input id="stok-qty" type="number" min="0" step="0.01" value={formStok.qty} onChange={(e) => setFormStok({ ...formStok, qty: e.target.value })} className="mt-1" />
                            </div>
                        </div>
                    </div>
                    <DialogFooter>
                        <Button variant="outline" onClick={() => setDialogStok(null)}>Batal</Button>
                        <Button onClick={simpanStok} disabled={formStok.kode_barang.trim() === '' || Number(formStok.qty) <= 0}>Simpan</Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>

            <Dialog open={dialogDistribusi !== null} onOpenChange={(v) => !v && setDialogDistribusi(null)}>
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>Distribusi Stok</DialogTitle>
                    </DialogHeader>
                    <div className="space-y-3">
                        <div>
                            <Label htmlFor="dist-kode">Kode barang</Label>
                            <Input id="dist-kode" value={formDistribusi.kode_barang} onChange={(e) => setFormDistribusi({ ...formDistribusi, kode_barang: e.target.value })} maxLength={50} className="mt-1" />
                        </div>
                        <div>
                            <Label htmlFor="dist-qty">Qty</Label>
                            <Input id="dist-qty" type="number" min="0" step="0.01" value={formDistribusi.qty} onChange={(e) => setFormDistribusi({ ...formDistribusi, qty: e.target.value })} className="mt-1" />
                        </div>
                        <div>
                            <Label htmlFor="dist-rawat">No. rawat (opsional)</Label>
                            <Input id="dist-rawat" value={formDistribusi.no_rawat} onChange={(e) => setFormDistribusi({ ...formDistribusi, no_rawat: e.target.value })} maxLength={50} className="mt-1" />
                        </div>
                    </div>
                    <DialogFooter>
                        <Button variant="outline" onClick={() => setDialogDistribusi(null)}>Batal</Button>
                        <Button onClick={kirimDistribusi} disabled={formDistribusi.kode_barang.trim() === '' || Number(formDistribusi.qty) <= 0}>Distribusikan</Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}

export default function BungkusIndex(props: Record<string, unknown>): React.JSX.Element {
    const isi = Index();
    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <div className="flex h-full min-0 flex-1 flex-col gap-4 p-4">
                {isi}
            </div>
        </AppLayout>
    );
}
