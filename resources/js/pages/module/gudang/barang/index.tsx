import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Head, router, usePage } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';
import { useState } from 'react';

interface Barang {
    id: number;
    kode: string;
    nama: string;
    kategori: string | null;
    satuan: string | null;
    formularium: number | null;
    aktif: boolean;
}

interface PageProps {
    daftar: { data: Barang[]; last_page: number; current_page: number; from: number | null; to: number | null; total: number };
    filters: { cari: string };
    flash?: { success?: string; error?: string };
}

function Index() {
    const { daftar, filters, flash } = usePage().props as unknown as PageProps;

    const [dialogTerbuka, setDialogTerbuka] = useState(false);
    const [editId, setEditId] = useState<number | null>(null);
    const [form, setForm] = useState({ kode: '', nama: '', kategori: '', satuan: '', formularium: '0' });
    const [cari, setCari] = useState(filters.cari || '');
    const [dialogKeluar, setDialogKeluar] = useState(false);
    const [kodeKeluar, setKodeKeluar] = useState('');
    const [qtyKeluar, setQtyKeluar] = useState('1');
    const [ruang, setRuang] = useState('');
    const [memproses, setMemproses] = useState(false);

    const bukaTambah = () => {
        setForm({ kode: '', nama: '', kategori: '', satuan: '', formularium: '0' });
        setEditId(null);
        setDialogTerbuka(true);
    };

    const bukaEdit = (b: Barang) => {
        setForm({
            kode: b.kode,
            nama: b.nama,
            kategori: b.kategori ?? '',
            satuan: b.satuan ?? '',
            formularium: String(b.formularium ?? 0),
        });
        setEditId(b.id);
        setDialogTerbuka(true);
    };

    const simpan = () => {
        if (editId === null) {
            router.post('/gudang/barang', form, { onSuccess: () => setDialogTerbuka(false) });
        } else {
            router.put(`/gudang/barang/${editId}`, form, { onSuccess: () => setDialogTerbuka(false) });
        }
    };

    const keluarkan = () => {
        router.post(
            '/gudang/barang/keluarkan',
            {
                items: [{ kode: kodeKeluar, qty: Number(qtyKeluar) }],
                ruang: ruang === '' ? null : ruang,
            },
            { onSuccess: () => setDialogKeluar(false) },
        );
    };

    const carikan = (e: React.FormEvent) => {
        e.preventDefault();
        router.get('/gudang/barang', { cari });
    };

    return (
        <>
            <Head title="Master Barang Gudang" />

            <div className="space-y-4">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-semibold">Master Barang</h1>
                        <p className="text-sm text-muted-foreground">Master tanpa kolom stok. Stok tersimpan di ledger mutasi per ruang dan batch.</p>
                    </div>

                    <div className="flex flex-wrap gap-2">
                        <form onSubmit={carikan} className="flex gap-2">
                            <Input value={cari} onChange={(e) => setCari(e.target.value)} placeholder="Kode atau nama" className="w-56" />
                            <Button type="submit" variant="outline">
                                Cari
                            </Button>
                        </form>

                        <Button onClick={bukaTambah}>Tambah Barang</Button>
                        <Button variant="outline" onClick={() => setDialogKeluar(true)}>
                            Pengeluaran BHP
                        </Button>
                    </div>
                </div>

                {flash?.success && <p className="text-sm text-emerald-700">{flash.success}</p>}
                {flash?.error && <p className="text-sm text-destructive">{flash.error}</p>}

                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">Daftar Barang</CardTitle>
                    </CardHeader>
                    <CardContent className="pt-6">
                        {daftar.data.length === 0 ? (
                            <p className="text-sm text-muted-foreground">Belum ada barang.</p>
                        ) : (
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Kode</TableHead>
                                        <TableHead>Nama</TableHead>
                                        <TableHead>Kategori</TableHead>
                                        <TableHead>Satuan</TableHead>
                                        <TableHead>Formularium</TableHead>
                                        <TableHead>Status</TableHead>
                                        <TableHead />
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {daftar.data.map((b) => (
                                        <TableRow key={b.id}>
                                            <TableCell className="font-mono">{b.kode}</TableCell>
                                            <TableCell>{b.nama}</TableCell>
                                            <TableCell>{b.kategori ?? '-'}</TableCell>
                                            <TableCell>{b.satuan ?? '-'}</TableCell>
                                            <TableCell>{b.formularium ?? '-'}</TableCell>
                                            <TableCell>
                                                {b.aktif ? <Badge variant="default">Aktif</Badge> : <Badge variant="secondary">Non-aktif</Badge>}
                                            </TableCell>
                                            <TableCell className="text-right">
                                                <Button
                                                    size="sm"
                                                    variant="outline"
                                                    onClick={() => router.get(`/gudang/barang/${b.id}/mutasi`)}
                                                    title="Ledger mutasi"
                                                >
                                                    Mutasi
                                                </Button>
                                                <Button size="sm" variant="outline" onClick={() => bukaEdit(b)}>
                                                    Ubah
                                                </Button>
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        )}
                    </CardContent>
                </Card>
            </div>

            <Dialog open={dialogTerbuka} onOpenChange={setDialogTerbuka}>
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>{editId === null ? 'Tambah' : 'Ubah'} barang gudang</DialogTitle>
                        <DialogDescription>Kode wajib unik. Formularium 0 tidak formularium.</DialogDescription>
                    </DialogHeader>

                    <div className="space-y-3">
                        {(['kode', 'nama', 'kategori', 'satuan'] as const).map((kunci) => (
                            <div key={kunci}>
                                <Label htmlFor={kunci}>{kunci}</Label>
                                <Input
                                    id={kunci}
                                    value={form[kunci]}
                                    onChange={(e) => setForm((s) => ({ ...s, [kunci]: e.target.value }))}
                                    className="mt-1"
                                />
                            </div>
                        ))}

                        <div>
                            <Label htmlFor="formularium">Formularium</Label>
                            <Input
                                id="formularium"
                                type="number"
                                min={0}
                                max={3}
                                value={form.formularium}
                                onChange={(e) => setForm((s) => ({ ...s, formularium: e.target.value }))}
                                className="mt-1"
                            />
                        </div>
                    </div>

                    <DialogFooter>
                        <Button variant="outline" onClick={() => setDialogTerbuka(false)}>
                            Batal
                        </Button>
                        <Button onClick={simpan}>Simpan</Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>

            <Dialog open={dialogKeluar} onOpenChange={setDialogKeluar}>
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>Pengeluaran BHP</DialogTitle>
                        <DialogDescription>Barang keluar langsung menjadi mutasi ledger pada batch dengan masa berlaku terdekat.</DialogDescription>
                    </DialogHeader>

                    <div className="space-y-3">
                        <div>
                            <Label htmlFor="kode-keluar">Kode barang</Label>
                            <Input id="kode-keluar" value={kodeKeluar} onChange={(e) => setKodeKeluar(e.target.value)} className="mt-1" />
                        </div>
                        <div>
                            <Label htmlFor="qty-keluar">Jumlah</Label>
                            <Input
                                id="qty-keluar"
                                type="number"
                                step="any"
                                min={0}
                                value={qtyKeluar}
                                onChange={(e) => setQtyKeluar(e.target.value)}
                                className="mt-1"
                            />
                        </div>
                        <div>
                            <Label htmlFor="ruang">Ruang (opsional)</Label>
                            <Input
                                id="ruang"
                                value={ruang}
                                onChange={(e) => setRuang(e.target.value)}
                                placeholder="Contoh: Ruang A"
                                className="mt-1"
                            />
                        </div>
                    </div>

                    <DialogFooter>
                        <Button variant="outline" onClick={() => setDialogKeluar(false)}>
                            Batal
                        </Button>
                        <Button onClick={keluarkan} disabled={kodeKeluar.trim() === '' || Number(qtyKeluar) <= 0 || memproses}>
                            Keluarkan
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