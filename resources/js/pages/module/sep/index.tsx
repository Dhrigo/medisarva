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
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Textarea } from '@/components/ui/textarea';
import AppLayout from '@/layouts/app-layout';
import { Head, router, usePage } from '@inertiajs/react';
import { FileCheck, Pencil, Plus, Search, Trash2 } from 'lucide-react';
import { useState } from 'react';

interface Sep {
    id: number;
    no_sep: string;
    no_kartu: string;
    no_rm: string | null;
    nama_pasien: string;
    tanggal_sep: string;
    jenis_pelayanan: 'ranap' | 'rajal';
    kelas_rawat: string | null;
    kode_diagnosa: string | null;
    kode_poli: string | null;
    kode_dokter: string | null;
    status: string;
    status_bridging: string;
    catatan: string | null;
}

interface Daftar {
    data: Sep[];
    current_page: number;
    last_page: number;
    total: number;
}

interface PageProps {
    daftar: Daftar;
    saring: { q: string };
    flash?: { success?: string; error?: string };
}

const kosong: Omit<Sep, 'id' | 'status' | 'status_bridging'> = {
    no_sep: '',
    no_kartu: '',
    no_rm: '',
    nama_pasien: '',
    tanggal_sep: '',
    jenis_pelayanan: 'rajal',
    kelas_rawat: '',
    kode_diagnosa: '',
    kode_poli: '',
    kode_dokter: '',
    catatan: '',
};

function Index() {
    const { daftar, saring, flash } = usePage().props as unknown as PageProps;
    const baris = daftar?.data ?? [];

    const [cari, setCari] = useState(saring?.q ?? '');
    const [dialog, setDialog] = useState<{ mode: 'tambah' | 'ubah'; sep?: Sep } | null>(null);
    const [isian, setIsian] = useState(kosong);
    const [hapus, setHapus] = useState<Sep | null>(null);
    const [memproses, setMemproses] = useState(false);

    const isi = (kunci: string, nilai: string) => setIsian((lama) => ({ ...lama, [kunci]: nilai }));

    const bukaTambah = () => {
        setIsian(kosong);
        setDialog({ mode: 'tambah' });
    };

    const bukaUbah = (sep: Sep) => {
        setIsian({
            no_sep: sep.no_sep,
            no_kartu: sep.no_kartu,
            no_rm: sep.no_rm ?? '',
            nama_pasien: sep.nama_pasien,
            tanggal_sep: String(sep.tanggal_sep).slice(0, 10),
            jenis_pelayanan: sep.jenis_pelayanan,
            kelas_rawat: sep.kelas_rawat ?? '',
            kode_diagnosa: sep.kode_diagnosa ?? '',
            kode_poli: sep.kode_poli ?? '',
            kode_dokter: sep.kode_dokter ?? '',
            catatan: sep.catatan ?? '',
        });
        setDialog({ mode: 'ubah', sep });
    };

    const kirimCari = (e: React.FormEvent) => {
        e.preventDefault();
        router.get('/sep', { q: cari, page: 1 }, { preserveState: true, replace: true });
    };

    const gantiHalaman = (halaman: number) => {
        router.get('/sep', { q: saring?.q ?? '', page: halaman }, { preserveState: true });
    };

    const simpan = () => {
        setMemproses(true);
        const opsi = { onFinish: () => setMemproses(false), onSuccess: () => setDialog(null) };
        if (dialog?.mode === 'ubah' && dialog.sep) {
            router.put(`/sep/${dialog.sep.id}`, isian, opsi);
        } else {
            router.post('/sep', isian, opsi);
        }
    };

    const jalankanHapus = () => {
        if (hapus === null) return;
        setMemproses(true);
        router.delete(`/sep/${hapus.id}`, {
            onFinish: () => {
                setMemproses(false);
                setHapus(null);
            },
        });
    };

    return (
        <>
            <Head title="SEP BPJS" />

            <div className="space-y-4">
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h1 className="flex items-center gap-2 text-2xl font-semibold">
                            <FileCheck className="h-6 w-6" />
                            SEP BPJS
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            {daftar?.total ?? 0} SEP tercatat. Penghapusan bersifat lunak: baris menjadi berstatus hapus.
                        </p>
                    </div>
                    <Button onClick={bukaTambah}>
                        <Plus className="mr-1 h-4 w-4" /> Terbitkan SEP
                    </Button>
                </div>

                {flash?.success && <p className="text-sm text-emerald-700">{flash.success}</p>}
                {flash?.error && <p className="text-sm text-destructive">{flash.error}</p>}

                <form onSubmit={kirimCari} className="flex gap-2">
                    <div className="relative flex-1">
                        <Search className="absolute top-2.5 left-2.5 h-4 w-4 text-muted-foreground" />
                        <Input
                            value={cari}
                            onChange={(e) => setCari(e.target.value)}
                            placeholder="Cari no. SEP, nama pasien, atau no. kartu…"
                            className="pl-8"
                        />
                    </div>
                    <Button type="submit" variant="outline">Cari</Button>
                </form>

                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">Daftar SEP</CardTitle>
                    </CardHeader>
                    <CardContent>
                        {baris.length === 0 ? (
                            <p className="text-sm text-muted-foreground">Belum ada SEP.</p>
                        ) : (
                            <div className="overflow-x-auto">
                                <Table>
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead>No. SEP</TableHead>
                                            <TableHead>Pasien</TableHead>
                                            <TableHead>No. Kartu</TableHead>
                                            <TableHead>Tanggal</TableHead>
                                            <TableHead>Layanan</TableHead>
                                            <TableHead>Status</TableHead>
                                            <TableHead>Bridging</TableHead>
                                            <TableHead className="text-right">Aksi</TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {baris.map((sep) => (
                                            <TableRow key={sep.id}>
                                                <TableCell className="font-medium">{sep.no_sep}</TableCell>
                                                <TableCell>{sep.nama_pasien}</TableCell>
                                                <TableCell>{sep.no_kartu}</TableCell>
                                                <TableCell>{String(sep.tanggal_sep).slice(0, 10)}</TableCell>
                                                <TableCell>
                                                    <Badge variant="outline">{sep.jenis_pelayanan}</Badge>
                                                </TableCell>
                                                <TableCell>
                                                    <Badge variant={sep.status === 'hapus' ? 'destructive' : 'default'}>
                                                        {sep.status}
                                                    </Badge>
                                                </TableCell>
                                                <TableCell>
                                                    <Badge variant="outline">{sep.status_bridging}</Badge>
                                                </TableCell>
                                                <TableCell className="text-right">
                                                    <div className="flex justify-end gap-1">
                                                        <Button
                                                            size="sm"
                                                            variant="ghost"
                                                            onClick={() => bukaUbah(sep)}
                                                            disabled={sep.status === 'hapus'}
                                                        >
                                                            <Pencil className="h-4 w-4" />
                                                        </Button>
                                                        <Button
                                                            size="sm"
                                                            variant="ghost"
                                                            onClick={() => setHapus(sep)}
                                                            disabled={sep.status === 'hapus'}
                                                        >
                                                            <Trash2 className="h-4 w-4" />
                                                        </Button>
                                                    </div>
                                                </TableCell>
                                            </TableRow>
                                        ))}
                                    </TableBody>
                                </Table>
                            </div>
                        )}

                        {(daftar?.last_page ?? 1) > 1 && (
                            <div className="mt-4 flex items-center justify-between text-sm">
                                <p className="text-muted-foreground">
                                    Halaman {daftar.current_page} dari {daftar.last_page}
                                </p>
                                <div className="flex gap-1">
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        disabled={daftar.current_page <= 1}
                                        onClick={() => gantiHalaman(daftar.current_page - 1)}
                                    >
                                        Sebelumnya
                                    </Button>
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        disabled={daftar.current_page >= daftar.last_page}
                                        onClick={() => gantiHalaman(daftar.current_page + 1)}
                                    >
                                        Berikutnya
                                    </Button>
                                </div>
                            </div>
                        )}
                    </CardContent>
                </Card>
            </div>

            <Dialog open={dialog !== null} onOpenChange={(v) => !v && setDialog(null)}>
                <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-lg">
                    <DialogHeader>
                        <DialogTitle>{dialog?.mode === 'ubah' ? 'Ubah SEP' : 'Terbitkan SEP'}</DialogTitle>
                    </DialogHeader>

                    <div className="grid gap-3 sm:grid-cols-2">
                        <div>
                            <Label htmlFor="sep-no">No. SEP</Label>
                            <Input id="sep-no" value={isian.no_sep} onChange={(e) => isi('no_sep', e.target.value)} maxLength={20} className="mt-1" />
                        </div>
                        <div>
                            <Label htmlFor="sep-kartu">No. Kartu</Label>
                            <Input id="sep-kartu" value={isian.no_kartu} onChange={(e) => isi('no_kartu', e.target.value)} maxLength={16} className="mt-1" />
                        </div>
                        <div>
                            <Label htmlFor="sep-rm">No. RM</Label>
                            <Input id="sep-rm" value={isian.no_rm ?? ''} onChange={(e) => isi('no_rm', e.target.value)} maxLength={20} className="mt-1" />
                        </div>
                        <div>
                            <Label htmlFor="sep-nama">Nama Pasien</Label>
                            <Input id="sep-nama" value={isian.nama_pasien} onChange={(e) => isi('nama_pasien', e.target.value)} maxLength={150} className="mt-1" />
                        </div>
                        <div>
                            <Label htmlFor="sep-tanggal">Tanggal SEP</Label>
                            <Input id="sep-tanggal" type="date" value={isian.tanggal_sep} onChange={(e) => isi('tanggal_sep', e.target.value)} className="mt-1" />
                        </div>
                        <div>
                            <Label>Jenis Pelayanan</Label>
                            <Select value={isian.jenis_pelayanan} onValueChange={(v) => isi('jenis_pelayanan', v)}>
                                <SelectTrigger className="mt-1">
                                    <SelectValue placeholder="Pilih layanan" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="rajal">Rawat Jalan</SelectItem>
                                    <SelectItem value="ranap">Rawat Inap</SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                        <div>
                            <Label htmlFor="sep-kelas">Kelas Rawat</Label>
                            <Input id="sep-kelas" value={isian.kelas_rawat ?? ''} onChange={(e) => isi('kelas_rawat', e.target.value)} maxLength={10} className="mt-1" />
                        </div>
                        <div>
                            <Label htmlFor="sep-diagnosa">Kode Diagnosa</Label>
                            <Input id="sep-diagnosa" value={isian.kode_diagnosa ?? ''} onChange={(e) => isi('kode_diagnosa', e.target.value)} maxLength={10} className="mt-1" />
                        </div>
                        <div>
                            <Label htmlFor="sep-poli">Kode Poli</Label>
                            <Input id="sep-poli" value={isian.kode_poli ?? ''} onChange={(e) => isi('kode_poli', e.target.value)} maxLength={10} className="mt-1" />
                        </div>
                        <div>
                            <Label htmlFor="sep-dokter">Kode Dokter</Label>
                            <Input id="sep-dokter" value={isian.kode_dokter ?? ''} onChange={(e) => isi('kode_dokter', e.target.value)} maxLength={20} className="mt-1" />
                        </div>
                        <div className="sm:col-span-2">
                            <Label htmlFor="sep-catatan">Catatan</Label>
                            <Textarea id="sep-catatan" value={isian.catatan ?? ''} onChange={(e) => isi('catatan', e.target.value)} rows={2} className="mt-1" />
                        </div>
                    </div>

                    <DialogFooter>
                        <Button variant="outline" onClick={() => setDialog(null)} disabled={memproses}>Batal</Button>
                        <Button onClick={simpan} disabled={memproses || isian.no_sep === '' || isian.nama_pasien === ''}>
                            {memproses ? 'Menyimpan…' : 'Simpan'}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>

            <Dialog open={hapus !== null} onOpenChange={(v) => !v && setHapus(null)}>
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>Hapus SEP {hapus?.no_sep}?</DialogTitle>
                    </DialogHeader>
                    <p className="text-sm text-muted-foreground">
                        SEP tidak dihapus permanen; statusnya menjadi hapus dan tidak dapat diubah lagi.
                    </p>
                    <DialogFooter>
                        <Button variant="outline" onClick={() => setHapus(null)} disabled={memproses}>Batal</Button>
                        <Button variant="destructive" onClick={jalankanHapus} disabled={memproses}>
                            {memproses ? 'Menghapus…' : 'Hapus'}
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
            <div className="flex h-full min-0 flex-1 flex-col gap-4 p-4">
                {isi}
            </div>
        </AppLayout>
    );
}
