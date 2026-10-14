import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Head, router, usePage } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';
import { Plus } from 'lucide-react';
import { useState } from 'react';

interface Kelahiran {
    id: number;
    nama_bayi: string;
    jenis_kelamin: string;
    panjang_cm: number | null;
    berat_gram: number | null;
}

interface Persalinan {
    id: number;
    cara: string;
    tanggal_persalinan: string;
    umur_gestasi_minggu: number | null;
    penyulit_maternal: string | null;
    penyulit_neonatal: string | null;
    pasien: { nama: string; no_rm: string } | null;
    kelahirans: Kelahiran[];
}

interface CaraTerm {
    value: string;
    label: string;
}

interface PageProps {
    persalinans: { data: Persalinan[]; last_page: number; current_page: number; total: number };
    caraPersalinan: CaraTerm[];
    pendaftarans: { id: number; nomor_register: string; pasien?: { nama: string; no_rm: string } | null }[];
    flash?: { success?: string; error?: string };
}

const CARA_LABEL: Record<string, string> = {
    spontan: 'Spontan',
    forseps: 'Forseps',
    vacuum: 'Vacuum',
    sectio_caesarea: 'Sectio Caesarea',
};

function Index() {
    const { persalinans, caraPersalinan, pendaftarans = [], flash } = usePage().props as unknown as PageProps;

    const [dialogBaru, setDialogBaru] = useState(false);
    const [dialogKelahiran, setDialogKelahiran] = useState<number | null>(null);

    const [form, setForm] = useState({
        pendaftaran_id: '',
        cara: 'spontan',
        tanggal_persalinan: new Date().toISOString().slice(0, 16),
        umur_gestasi_minggu: '38',
        penyulit_maternal: '',
        penyulit_neonatal: '',
    });

    const [kelahiran, setKelahiran] = useState({
        nama_bayi: '',
        jenis_kelamin: 'L',
        panjang_cm: '',
        berat_gram: '',
        astat_bayi: '',
        nama_ayah: '',
        nama_ibu: '',
    });

    const simpanPersalinan = () => {
        router.post(
            '/obstetri/persalinan',
            { ...form, umur_gestasi_minggu: Number(form.umur_gestasi_minggu) },
            { onSuccess: () => setDialogBaru(false) },
        );
    };

    const simpanKelahiran = () => {
        if (dialogKelahiran === null) return;

        router.post(
            `/obstetri/persalinan/${dialogKelahiran}/kelahiran`,
            {
                ...kelahiran,
                panjang_cm: kelahiran.panjang_cm === '' ? null : Number(kelahiran.panjang_cm),
                berat_gram: kelahiran.berat_gram === '' ? null : Number(kelahiran.berat_gram),
            },
            {
                onSuccess: () => {
                    setDialogKelahiran(null);
                    setKelahiran({
                        nama_bayi: '',
                        jenis_kelamin: 'L',
                        panjang_cm: '',
                        berat_gram: '',
                        astat_bayi: '',
                        nama_ayah: '',
                        nama_ibu: '',
                    });
                },
            },
        );
    };

    return (
        <>
            <Head title="Persalinan" />

            <div className="space-y-4">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-semibold">Persalinan</h1>
                        <p className="text-sm text-muted-foreground">Umur gestasi di batas 20–42 minggu; bayi kembar tercatat berpisah.</p>
                    </div>

                    <Button onClick={() => setDialogBaru(true)}>
                        <Plus className="mr-2 h-4 w-4" /> Catat Persalinan
                    </Button>
                </div>

                {flash?.success && <p className="text-sm text-emerald-700">{flash.success}</p>}
                {flash?.error && <p className="text-sm text-destructive">{flash.error}</p>}

                {persalinans.data.length === 0 ? (
                    <Card>
                        <CardContent className="pt-6 text-sm text-muted-foreground">Belum ada catatan persalinan.</CardContent>
                    </Card>
                ) : (
                    <Card>
                        <CardContent className="pt-6">
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Pasien</TableHead>
                                        <TableHead>Cara</TableHead>
                                        <TableHead>Tanggal</TableHead>
                                        <TableHead>Gestasi</TableHead>
                                        <TableHead>Bayi</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {persalinans.data.map((p) => {
                                        const isKembar = p.kelahirans.length > 1;

                                        return (
                                            <TableRow key={p.id}>
                                                <TableCell>
                                                    {p.pasien?.nama ?? '-'}
                                                    <span className="block text-xs text-muted-foreground">{p.pasien?.no_rm ?? '-'}</span>
                                                </TableCell>
                                                <TableCell>{CARA_LABEL[p.cara] ?? p.cara}</TableCell>
                                                <TableCell>{p.tanggal_persalinan}</TableCell>
                                                <TableCell>{p.umur_gestasi_minggu ?? '-'} minggu</TableCell>
                                                <TableCell>
                                                    {p.kelahirans.length === 0 ? (
                                                        <Button size="sm" variant="outline" onClick={() => setDialogKelahiran(p.id)}>
                                                            Catat Bayi
                                                        </Button>
                                                    ) : (
                                                        <div className="flex flex-wrap gap-1">
                                                            {p.kelahirans.map((k) => (
                                                                <Badge key={k.id} variant="outline">
                                                                    {k.nama_bayi} ({k.jenis_kelamin}
                                                                    {k.berat_gram ? `, ${k.berat_gram} g` : ''})
                                                                </Badge>
                                                            ))}
                                                            {isKembar && <span className="text-xs text-muted-foreground">(kembar)</span>}
                                                        </div>
                                                    )}
                                                </TableCell>
                                            </TableRow>
                                        );
                                    })}
                                </TableBody>
                            </Table>
                        </CardContent>
                    </Card>
                )}
            </div>

            <Dialog open={dialogBaru} onOpenChange={setDialogBaru}>
                <DialogContent className="sm:max-w-lg">
                    <DialogHeader>
                        <DialogTitle>Catat Persalinan</DialogTitle>
                        <DialogDescription>Gestasi di luar 20-42 minggu akan ditolak sistem.</DialogDescription>
                    </DialogHeader>

                    <div className="space-y-3">
                        <div>
                            <Label>Pendaftaran</Label>
                            <Select value={form.pendaftaran_id} onValueChange={(v) => setForm((s) => ({ ...s, pendaftaran_id: v }))}>
                                <SelectTrigger className="mt-1">
                                    <SelectValue placeholder="Pilih pendaftaran (pasien otomatis)" />
                                </SelectTrigger>
                                <SelectContent>
                                    {pendaftarans.map((p) => (
                                        <SelectItem key={p.id} value={String(p.id)}>
                                            {p.nomor_register} — {p.pasien?.nama ?? '-'}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>

                        <div>
                            <Label>Cara Persalinan</Label>
                            <Select value={form.cara} onValueChange={(v) => setForm((s) => ({ ...s, cara: v }))}>
                                <SelectTrigger className="mt-1">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    {caraPersalinan.map((c) => (
                                        <SelectItem key={c.value} value={c.value}>
                                            {CARA_LABEL[c.value] ?? c.label}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>

                        <div className="grid gap-3 sm:grid-cols-2">
                            <div>
                                <Label htmlFor="tanggal-persalinan">Tanggal</Label>
                                <Input
                                    id="tanggal-persalinan"
                                    type="datetime-local"
                                    value={form.tanggal_persalinan}
                                    onChange={(e) => setForm((s) => ({ ...s, tanggal_persalinan: e.target.value }))}
                                    className="mt-1"
                                />
                            </div>
                            <div>
                                <Label htmlFor="gestasi">Umur Gestasi (minggu)</Label>
                                <Input
                                    id="gestasi"
                                    type="number"
                                    min={20}
                                    max={42}
                                    value={form.umur_gestasi_minggu}
                                    onChange={(e) => setForm((s) => ({ ...s, umur_gestasi_minggu: e.target.value }))}
                                    className="mt-1"
                                />
                            </div>
                        </div>

                        <div className="grid gap-3 sm:grid-cols-2">
                            <div>
                                <Label htmlFor="maternal">Penyulit Maternal</Label>
                                <Input
                                    id="maternal"
                                    value={form.penyulit_maternal}
                                    onChange={(e) => setForm((s) => ({ ...s, penyulit_maternal: e.target.value }))}
                                    className="mt-1"
                                />
                            </div>
                            <div>
                                <Label htmlFor="neonatal">Penyulit Neonatal</Label>
                                <Input
                                    id="neonatal"
                                    value={form.penyulit_neonatal}
                                    onChange={(e) => setForm((s) => ({ ...s, penyulit_neonatal: e.target.value }))}
                                    className="mt-1"
                                />
                            </div>
                        </div>
                    </div>

                    <DialogFooter>
                        <Button variant="outline" onClick={() => setDialogBaru(false)}>
                            Batal
                        </Button>
                        <Button onClick={simpanPersalinan} disabled={!form.pendaftaran_id}>
                            Simpan
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>

            <Dialog open={dialogKelahiran !== null} onOpenChange={(v) => !v && setDialogKelahiran(null)}>
                <DialogContent className="sm:max-w-lg">
                    <DialogHeader>
                        <DialogTitle>Catat Kelahiran</DialogTitle>
                        <DialogDescription>Bayi kembar dapat dicatat terpisah pada persalinan yang sama.</DialogDescription>
                    </DialogHeader>

                    <div className="space-y-3">
                        <div>
                            <Label htmlFor="nama-bayi">Nama Bayi</Label>
                            <Input
                                id="nama-bayi"
                                value={kelahiran.nama_bayi}
                                onChange={(e) => setKelahiran((s) => ({ ...s, nama_bayi: e.target.value }))}
                                className="mt-1"
                            />
                        </div>

                        <div className="grid gap-3 sm:grid-cols-2">
                            <div>
                                <Label>Jenis Kelamin</Label>
                                <Select value={kelahiran.jenis_kelamin} onValueChange={(v) => setKelahiran((s) => ({ ...s, jenis_kelamin: v }))}>
                                    <SelectTrigger className="mt-1">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="L">Laki-laki</SelectItem>
                                        <SelectItem value="P">Perempuan</SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                            <div>
                                <Label htmlFor="astat">Apgar</Label>
                                <Input
                                    id="astat"
                                    value={kelahiran.astat_bayi}
                                    onChange={(e) => setKelahiran((s) => ({ ...s, astat_bayi: e.target.value }))}
                                    placeholder="Contoh: 8-9"
                                    className="mt-1"
                                />
                            </div>
                        </div>

                        <div className="grid gap-3 sm:grid-cols-2">
                            <div>
                                <Label htmlFor="panjang">Panjang (cm)</Label>
                                <Input
                                    id="panjang"
                                    type="number"
                                    min={20}
                                    max={100}
                                    value={kelahiran.panjang_cm}
                                    onChange={(e) => setKelahiran((s) => ({ ...s, panjang_cm: e.target.value }))}
                                    className="mt-1"
                                />
                            </div>
                            <div>
                                <Label htmlFor="berat">Berat (gram)</Label>
                                <Input
                                    id="berat"
                                    type="number"
                                    min={300}
                                    max={7000}
                                    value={kelahiran.berat_gram}
                                    onChange={(e) => setKelahiran((s) => ({ ...s, berat_gram: e.target.value }))}
                                    className="mt-1"
                                />
                            </div>
                        </div>

                        <div className="grid gap-3 sm:grid-cols-2">
                            <div>
                                <Label htmlFor="ayah">Nama Ayah</Label>
                                <Input
                                    id="ayah"
                                    value={kelahiran.nama_ayah}
                                    onChange={(e) => setKelahiran((s) => ({ ...s, nama_ayah: e.target.value }))}
                                    className="mt-1"
                                />
                            </div>
                            <div>
                                <Label htmlFor="ibu">Nama Ibu</Label>
                                <Input
                                    id="ibu"
                                    value={kelahiran.nama_ibu}
                                    onChange={(e) => setKelahiran((s) => ({ ...s, nama_ibu: e.target.value }))}
                                    className="mt-1"
                                />
                            </div>
                        </div>
                    </div>

                    <DialogFooter>
                        <Button variant="outline" onClick={() => setDialogKelahiran(null)}>
                            Batal
                        </Button>
                        <Button onClick={simpanKelahiran} disabled={kelahiran.nama_bayi.trim() === ''}>
                            Simpan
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