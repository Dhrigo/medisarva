import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Dialog, DialogContent, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Head, router, usePage } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';
import { CheckCircle2, Plus, Timer } from 'lucide-react';
import { useState } from 'react';

interface Operasi {
    id: number;
    nama_operasi: string;
    jenis_operasi: string | null;
    golongan_operasi: string | null;
    tanggal_mulai: string;
    tanggal_selesai: string | null;
    durasi_menit: number | null;
    status: string;
    pasien: { nama: string; no_rm: string } | null;
}

interface PageProps {
    operasian: {
        data: Operasi[];
        last_page: number;
        current_page: number;
        total: number;
    };
    filters: { status: string };
    flash?: { success?: string; error?: string };
}

const STATUS: Record<string, { label: string; varian: 'default' | 'secondary' | 'destructive' | 'outline' }> = {
    dijadwalkan: { label: 'Dijadwalkan', varian: 'secondary' },
    dalam_proses: { label: 'Dalam Proses', varian: 'default' },
    selesai: { label: 'Selesai', varian: 'outline' },
    batal: { label: 'Batal', varian: 'destructive' },
};

const GOLONGAN: Record<string, string> = {
    elective: 'Elektif',
    emergency: 'Emergency',
    cito: 'Cito',
};

function Index() {
    const { operasian, filters, flash } = usePage().props as unknown as PageProps;

    const [dialogBaru, setDialogBaru] = useState(false);
    const [form, setForm] = useState({
        pendaftaran_id: '',
        pasien_id: '',
        jenis_operasi: '',
        golongan_operasi: 'elective',
        nama_operasi: '',
        tanggal_mulai: new Date().toISOString().slice(0, 16),
        menggunakan_implan: false,
        jenis_implan: '',
        nama_implan: '',
        no_seri_implan: '',
        laporan_operasi: '',
    });

    const statusInfo = (status: string) => STATUS[status] ?? { label: status, varian: 'outline' as const };

    const simpanOperasi = () => {
        router.post(
            '/bedah/operasi',
            {
                ...form,
                menggunakan_implan: String(form.menggunakan_implan ? 1 : 0),
            },
            { onSuccess: () => setDialogBaru(false) },
        );
    };

    return (
        <>
            <Head title="Operasi" />

            <div className="space-y-4">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-semibold">Bedah</h1>
                        <p className="text-sm text-muted-foreground">Durasi dihitung server dari waktu mulai dan selesai; implan wajib nomor seri.</p>
                    </div>
                    <Button onClick={() => setDialogBaru(true)}>
                        <Plus className="mr-2 h-4 w-4" /> Jadwalkan Operasi
                    </Button>
                </div>

                {flash?.success && <p className="text-sm text-emerald-700">{flash.success}</p>}
                {flash?.error && <p className="text-sm text-destructive">{flash.error}</p>}

                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">Daftar Operasi</CardTitle>
                    </CardHeader>
                    <CardContent className="pt-6">
                        {operasian.data.length === 0 ? (
                            <p className="text-sm text-muted-foreground">Belum ada operasi.</p>
                        ) : (
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Pasien</TableHead>
                                        <TableHead>Nama Operasi</TableHead>
                                        <TableHead>Golongan</TableHead>
                                        <TableHead>Mulai</TableHead>
                                        <TableHead>Durasi</TableHead>
                                        <TableHead>Status</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {operasian.data.map((o) => {
                                        const info = statusInfo(o.status);

                                        return (
                                            <TableRow key={o.id} className="cursor-pointer" onClick={() => router.get(`/bedah/operasi/${o.id}`)}>
                                                <TableCell>
                                                    {o.pasien?.nama ?? '-'}
                                                    <span className="block text-xs text-muted-foreground">{o.pasien?.no_rm ?? '-'}</span>
                                                </TableCell>
                                                <TableCell>{o.nama_operasi}</TableCell>
                                                <TableCell>{GOLONGAN[o.golongan_operasi ?? ''] ?? '-'}</TableCell>
                                                <TableCell>{o.tanggal_mulai}</TableCell>
                                                <TableCell>
                                                    {o.durasi_menit !== null ? (
                                                        <span className="font-mono">
                                                            <Timer className="mr-1 inline h-3 w-3" />
                                                            {o.durasi_menit} mnt
                                                        </span>
                                                    ) : (
                                                        '-'
                                                    )}
                                                </TableCell>
                                                <TableCell>
                                                    <Badge variant={info.varian}>{info.label}</Badge>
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

            <Dialog open={dialogBaru} onOpenChange={setDialogBaru}>
                <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-xl">
                    <DialogHeader>
                        <DialogTitle>Jadwalkan Operasi</DialogTitle>
                    </DialogHeader>

                    <div className="space-y-3">
                        <div className="grid gap-3 sm:grid-cols-2">
                            <div>
                                <Label htmlFor="pendaftaran-id">ID Pendaftaran</Label>
                                <Input
                                    id="pendaftaran-id"
                                    type="number"
                                    value={form.pendaftaran_id}
                                    onChange={(e) => setForm((s) => ({ ...s, pendaftaran_id: e.target.value }))}
                                    className="mt-1"
                                />
                            </div>
                            <div>
                                <Label htmlFor="pasien-id">ID Pasien</Label>
                                <Input
                                    id="pasien-id"
                                    type="number"
                                    value={form.pasien_id}
                                    onChange={(e) => setForm((s) => ({ ...s, pasien_id: e.target.value }))}
                                    className="mt-1"
                                />
                            </div>
                        </div>

                        <div>
                            <Label htmlFor="nama-operasi">Nama Operasi</Label>
                            <Input
                                id="nama-operasi"
                                value={form.nama_operasi}
                                onChange={(e) => setForm((s) => ({ ...s, nama_operasi: e.target.value }))}
                                className="mt-1"
                            />
                        </div>

                        <div className="grid gap-3 sm:grid-cols-2">
                            <div>
                                <Label htmlFor="jenis-operasi">Jenis</Label>
                                <Input
                                    id="jenis-operasi"
                                    value={form.jenis_operasi}
                                    onChange={(e) => setForm((s) => ({ ...s, jenis_operasi: e.target.value }))}
                                    className="mt-1"
                                />
                            </div>
                            <div>
                                <Label>Golongan</Label>
                                <Select value={form.golongan_operasi} onValueChange={(v) => setForm((s) => ({ ...s, golongan_operasi: v }))}>
                                    <SelectTrigger className="mt-1">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="elective">Elektif</SelectItem>
                                        <SelectItem value="emergency">Emergency</SelectItem>
                                        <SelectItem value="cito">Cito</SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>

                        <div>
                            <Label htmlFor="tanggal-mulai">Waktu Mulai</Label>
                            <Input
                                id="tanggal-mulai"
                                type="datetime-local"
                                value={form.tanggal_mulai}
                                onChange={(e) => setForm((s) => ({ ...s, tanggal_mulai: e.target.value }))}
                                className="mt-1"
                            />
                        </div>

                        <label className="flex items-center gap-2 text-sm">
                            <input
                                type="checkbox"
                                checked={form.menggunakan_implan}
                                onChange={(e) => setForm((s) => ({ ...s, menggunakan_implan: e.target.checked }))}
                            />
                            Memakai implan
                        </label>

                        {form.menggunakan_implan && (
                            <div className="grid gap-3 sm:grid-cols-3">
                                <div>
                                    <Label htmlFor="jenis-implan">Jenis Implan</Label>
                                    <Input
                                        id="jenis-implan"
                                        value={form.jenis_implan}
                                        onChange={(e) => setForm((s) => ({ ...s, jenis_implan: e.target.value }))}
                                        className="mt-1"
                                    />
                                </div>
                                <div>
                                    <Label htmlFor="nama-implan">Nama Implan</Label>
                                    <Input
                                        id="nama-implan"
                                        value={form.nama_implan}
                                        onChange={(e) => setForm((s) => ({ ...s, nama_implan: e.target.value }))}
                                        className="mt-1"
                                    />
                                </div>
                                <div>
                                    <Label htmlFor="no-seri">Nomor Seri</Label>
                                    <Input
                                        id="no-seri"
                                        value={form.no_seri_implan}
                                        onChange={(e) => setForm((s) => ({ ...s, no_seri_implan: e.target.value }))}
                                        className="mt-1"
                                    />
                                </div>
                            </div>
                        )}
                    </div>

                    <DialogFooter>
                        <Button variant="outline" onClick={() => setDialogBaru(false)}>
                            Batal
                        </Button>
                        <Button onClick={simpanOperasi} disabled={!form.pendaftaran_id || !form.pasien_id || form.nama_operasi.trim() === ''}>
                            <CheckCircle2 className="mr-2 h-4 w-4" />
                            Jadwalkan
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