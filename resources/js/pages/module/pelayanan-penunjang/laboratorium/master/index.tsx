import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Head, router, useForm, usePage } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';
import { FlaskConical, Plus, ShieldCheck, ShieldQuestion, Trash2 } from 'lucide-react';
import { useState } from 'react';

interface Rentang {
    id: number;
    jenis_kelamin: string | null;
    usia_min_bulan: number | null;
    usia_max_bulan: number | null;
    nilai_min: string | null;
    nilai_max: string | null;
    nilai_min_kritis: string | null;
    nilai_max_kritis: string | null;
    catatan: string | null;
    aktif: boolean;
    terverifikasi: boolean;
    terverifikasi_oleh: number | null;
    terverifikasi_pada: string | null;
}

interface Parameter {
    id: number;
    kode: string;
    nama: string;
    satuan: string | null;
    loinc: string | null;
    metode: string | null;
    numerik: boolean;
    aktif: boolean;
    urutan: number | null;
    rentangs: Rentang[];
}

interface Flash {
    success?: string;
    error?: string;
}

interface PageProps {
    parameters: {
        data: Parameter[];
        current_page: number;
        last_page: number;
        from: number | null;
        to: number | null;
        total: number;
    };
    filters: { cari: string };
    canManage: boolean;
    dapatVerifikasi: boolean;
    flash: Flash;
}

const SEMUA_GENDER = '__semua__';

function genderLabel(jk: string | null): string {
    if (jk === 'L') return 'Laki-laki';
    if (jk === 'P') return 'Perempuan';
    return 'Semua';
}

function rentangUsia(min: number | null, maks: number | null): string {
    if (min === null && maks === null) return 'Semua usia';
    if (min === null) return `<= ${maks} bulan`;
    if (maks === null) return `>= ${min} bulan`;
    return `${min}–${maks} bulan`;
}

function Master() {
    const { parameters, filters, canManage, dapatVerifikasi, flash } = usePage().props as unknown as PageProps;

    const [cari, setCari] = useState(filters.cari);
    const [dialogParameter, setDialogParameter] = useState(false);
    const [dialogRentang, setDialogRentang] = useState<number | null>(null);
    const [rentangEdit, setRentangEdit] = useState<Rentang | null>(null);

    const form = useForm({
        id: 0,
        kode: '',
        nama: '',
        satuan: '',
        loinc: '',
        metode: '',
        numerik: true,
        aktif: true,
        urutan: '',
    });

    const rentangForm = useForm({
        lab_parameter_id: 0,
        jenis_kelamin: '',
        usia_min_bulan: '',
        usia_max_bulan: '',
        nilai_min: '',
        nilai_max: '',
        nilai_min_kritis: '',
        nilai_max_kritis: '',
        catatan: '',
        aktif: true,
    });

    const bukaTambahParameter = () => {
        form.setData({
            id: 0,
            kode: '',
            nama: '',
            satuan: '',
            loinc: '',
            metode: '',
            numerik: true,
            aktif: true,
            urutan: '',
        });
        form.clearErrors();
        setDialogParameter(true);
    };

    const bukaEditParameter = (p: Parameter) => {
        form.setData({
            id: p.id,
            kode: p.kode,
            nama: p.nama,
            satuan: p.satuan ?? '',
            loinc: p.loinc ?? '',
            metode: p.metode ?? '',
            numerik: p.numerik,
            aktif: p.aktif,
            urutan: p.urutan === null ? '' : String(p.urutan),
        });
        form.clearErrors();
        setDialogParameter(true);
    };

    const kirimParameter = () => {
        form.transform(() => ({
            kode: form.data.kode,
            nama: form.data.nama,
            satuan: form.data.satuan === '' ? null : form.data.satuan,
            loinc: form.data.loinc === '' ? null : form.data.loinc,
            metode: form.data.metode === '' ? null : form.data.metode,
            numerik: form.data.numerik,
            aktif: form.data.aktif,
            urutan: form.data.urutan === '' ? null : Number(form.data.urutan),
        }));

        if (form.data.id === 0) {
            form.post('/pelayanan-penunjang/laboratorium-master/parameter');
            return;
        }

        form.put(`/pelayanan-penunjang/laboratorium-master/parameter/${form.data.id}`);
    };

    const bukaTambahRentang = (parameterId: number) => {
        rentangForm.setData({
            lab_parameter_id: parameterId,
            jenis_kelamin: SEMUA_GENDER,
            usia_min_bulan: '',
            usia_max_bulan: '',
            nilai_min: '',
            nilai_max: '',
            nilai_min_kritis: '',
            nilai_max_kritis: '',
            catatan: '',
            aktif: true,
        });
        rentangForm.clearErrors();
        setRentangEdit(null);
        setDialogRentang(parameterId);
    };

    const bukaEditRentang = (parameterId: number, r: Rentang) => {
        rentangForm.setData({
            lab_parameter_id: parameterId,
            jenis_kelamin: r.jenis_kelamin ?? SEMUA_GENDER,
            usia_min_bulan: r.usia_min_bulan === null ? '' : String(r.usia_min_bulan),
            usia_max_bulan: r.usia_max_bulan === null ? '' : String(r.usia_max_bulan),
            nilai_min: r.nilai_min ?? '',
            nilai_max: r.nilai_max ?? '',
            nilai_min_kritis: r.nilai_min_kritis ?? '',
            nilai_max_kritis: r.nilai_max_kritis ?? '',
            catatan: r.catatan ?? '',
            aktif: r.aktif,
        });
        rentangForm.clearErrors();
        setRentangEdit(r);
        setDialogRentang(parameterId);
    };

    const kirimRentang = () => {
        rentangForm.transform(() => ({
            lab_parameter_id: rentangForm.data.lab_parameter_id,
            jenis_kelamin: rentangForm.data.jenis_kelamin === SEMUA_GENDER ? null : rentangForm.data.jenis_kelamin,
            usia_min_bulan: rentangForm.data.usia_min_bulan === '' ? null : Number(rentangForm.data.usia_min_bulan),
            usia_max_bulan: rentangForm.data.usia_max_bulan === '' ? null : Number(rentangForm.data.usia_max_bulan),
            nilai_min: rentangForm.data.nilai_min === '' ? null : rentangForm.data.nilai_min,
            nilai_max: rentangForm.data.nilai_max === '' ? null : rentangForm.data.nilai_max,
            nilai_min_kritis: rentangForm.data.nilai_min_kritis === '' ? null : rentangForm.data.nilai_min_kritis,
            nilai_max_kritis: rentangForm.data.nilai_max_kritis === '' ? null : rentangForm.data.nilai_max_kritis,
            catatan: rentangForm.data.catatan === '' ? null : rentangForm.data.catatan,
            aktif: rentangForm.data.aktif,
        }));

        if (rentangEdit) {
            rentangForm.put(`/pelayanan-penunjang/laboratorium-master/rentang/${rentangEdit.id}`);
            return;
        }

        rentangForm.post('/pelayanan-penunjang/laboratorium-master/rentang');
    };

    const hapusParameter = (p: Parameter) => {
        if (!confirm(`Hapus parameter "${p.nama}"?`)) return;
        router.delete(`/pelayanan-penunjang/laboratorium-master/parameter/${p.id}`, {
            preserveScroll: true,
        });
    };

    const ubahVerifikasi = (arah: 'verifikasi' | 'cabut', id: number) => {
        const url = `/pelayanan-penunjang/laboratorium-master/rentang/${id}/verifikasi`;
        const konfirmasi =
            arah === 'verifikasi'
                ? 'Tandai rentang ini sudah ditelaah? Setelah ditandai, rentang dipakai menilai hasil.'
                : 'Cabut penanda verifikasi? Rentang akan berhenti dipakai menilai hasil.';

        if (!confirm(konfirmasi)) return;

        if (arah === 'verifikasi') {
            router.post(url, {}, { preserveScroll: true });
            return;
        }

        router.delete(url, { preserveScroll: true });
    };

    const hapusRentang = (r: Rentang) => {
        if (!confirm('Hapus rentang rujukan ini?')) return;
        router.delete(`/pelayanan-penunjang/laboratorium-master/rentang/${r.id}`, {
            preserveScroll: true,
        });
    };

    return (
        <>
            <Head title="Master Laboratorium" />

            <div className="space-y-4">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="flex items-center gap-2 text-2xl font-semibold">
                            <FlaskConical className="h-6 w-6" />
                            Master Laboratorium
                        </h1>
                        <p className="text-sm text-muted-foreground">Parameter pemeriksaan dan rentang rujukan yang dipakai menilai hasil</p>
                    </div>

                    <div className="flex gap-2">
                        <Input
                            value={cari}
                            onChange={(e) => setCari(e.target.value)}
                            onKeyDown={(e) => {
                                if (e.key === 'Enter') router.get('/pelayanan-penunjang/laboratorium-master', { cari });
                            }}
                            placeholder="Cari nama, kode, atau LOINC"
                            className="w-64"
                        />
                        <Button variant="outline" onClick={() => router.get('/pelayanan-penunjang/laboratorium-master', { cari })}>
                            Cari
                        </Button>
                        {canManage && (
                            <Button onClick={bukaTambahParameter}>
                                <Plus className="mr-2 h-4 w-4" />
                                Parameter
                            </Button>
                        )}
                    </div>
                </div>

                {flash?.success && <p className="text-sm text-emerald-700">{flash.success}</p>}

                {parameters.data.length === 0 ? (
                    <Card>
                        <CardContent className="space-y-2 pt-6 text-sm text-muted-foreground">
                            <p>Belum ada parameter laboratorium.</p>
                            <p>
                                Nilai rujukan tidak boleh dikarang sistem. Masukkan angka beserta sumbernya dari pedoman laboratorium instalasi ini.
                            </p>
                        </CardContent>
                    </Card>
                ) : (
                    parameters.data.map((parameter) => (
                        <Card key={parameter.id}>
                            <CardHeader className="flex flex-row items-start justify-between gap-4">
                                <div>
                                    <CardTitle className="text-base">
                                        {parameter.nama}
                                        {parameter.satuan && (
                                            <span className="ml-2 text-sm font-normal text-muted-foreground">({parameter.satuan})</span>
                                        )}
                                    </CardTitle>
                                    <div className="mt-1 flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
                                        <span className="font-mono">{parameter.kode}</span>
                                        {parameter.loinc && <span>LOINC {parameter.loinc}</span>}
                                        {parameter.metode && <span>Metode {parameter.metode}</span>}
                                        {!parameter.numerik && <Badge variant="outline">Non-numerik</Badge>}
                                        {!parameter.aktif && <Badge variant="secondary">Nonaktif</Badge>}
                                    </div>
                                </div>

                                {canManage && (
                                    <div className="flex shrink-0 gap-2">
                                        <Button variant="outline" size="sm" onClick={() => bukaEditParameter(parameter)}>
                                            Ubah
                                        </Button>
                                        <Button variant="outline" size="sm" onClick={() => bukaTambahRentang(parameter.id)}>
                                            <Plus className="mr-1 h-4 w-4" />
                                            Rentang
                                        </Button>
                                        <Button variant="ghost" size="sm" onClick={() => hapusParameter(parameter)}>
                                            <Trash2 className="h-4 w-4" />
                                        </Button>
                                    </div>
                                )}
                            </CardHeader>

                            <CardContent>
                                {parameter.rentangs.length === 0 ? (
                                    <p className="text-sm text-destructive">
                                        Belum ada rentang rujukan. Parameter numerik tanpa rentang akan menolak penyimpanan hasil.
                                    </p>
                                ) : (
                                    <Table>
                                        <TableHeader>
                                            <TableRow>
                                                <TableHead>Jenis Kelamin</TableHead>
                                                <TableHead>Rentang Usia</TableHead>
                                                <TableHead>Nilai Normal</TableHead>
                                                <TableHead>Ambang Kritis</TableHead>
                                                <TableHead>Sumber</TableHead>
                                                <TableHead>Status</TableHead>
                                                {canManage && <TableHead />}
                                            </TableRow>
                                        </TableHeader>
                                        <TableBody>
                                            {parameter.rentangs.map((rentang) => (
                                                <TableRow key={rentang.id} className={rentang.aktif ? undefined : 'opacity-60'}>
                                                    <TableCell>{genderLabel(rentang.jenis_kelamin)}</TableCell>
                                                    <TableCell>{rentangUsia(rentang.usia_min_bulan, rentang.usia_max_bulan)}</TableCell>
                                                    <TableCell className="font-mono text-sm">
                                                        {rentang.nilai_min ?? '-'} – {rentang.nilai_max ?? '-'}
                                                    </TableCell>
                                                    <TableCell className="font-mono text-sm text-red-600">
                                                        {rentang.nilai_min_kritis ?? '-'} / {rentang.nilai_max_kritis ?? '-'}
                                                    </TableCell>
                                                    <TableCell className="max-w-xs text-sm text-muted-foreground">{rentang.catatan ?? '-'}</TableCell>
                                                    {canManage && (
                                                        <TableCell className="text-right">
                                                            <Button variant="ghost" size="sm" onClick={() => bukaEditRentang(parameter.id, rentang)}>
                                                                Ubah
                                                            </Button>
                                                            {dapatVerifikasi && (
                                                                <Button
                                                                    variant="ghost"
                                                                    size="sm"
                                                                    title={rentang.terverifikasi ? 'Cabut verifikasi' : 'Tandai terverifikasi'}
                                                                    onClick={() =>
                                                                        ubahVerifikasi(rentang.terverifikasi ? 'cabut' : 'verifikasi', rentang.id)
                                                                    }
                                                                >
                                                                    {rentang.terverifikasi ? (
                                                                        <ShieldCheck className="h-4 w-4 text-emerald-700" />
                                                                    ) : (
                                                                        <ShieldQuestion className="h-4 w-4 text-amber-700" />
                                                                    )}
                                                                </Button>
                                                            )}
                                                            <Button variant="ghost" size="sm" onClick={() => hapusRentang(rentang)}>
                                                                <Trash2 className="h-4 w-4" />
                                                            </Button>
                                                        </TableCell>
                                                    )}
                                                </TableRow>
                                            ))}
                                        </TableBody>
                                    </Table>
                                )}
                            </CardContent>
                        </Card>
                    ))
                )}

                {parameters.last_page > 1 && (
                    <div className="flex items-center justify-between text-sm text-muted-foreground">
                        <span>
                            Menampilkan {parameters.from ?? 0}–{parameters.to ?? 0} dari {parameters.total} parameter
                        </span>
                        <div className="flex gap-2">
                            <Button
                                variant="outline"
                                size="sm"
                                disabled={parameters.current_page <= 1}
                                onClick={() =>
                                    router.get('/pelayanan-penunjang/laboratorium-master', {
                                        cari,
                                        page: parameters.current_page - 1,
                                    })
                                }
                            >
                                Sebelumnya
                            </Button>
                            <Button
                                variant="outline"
                                size="sm"
                                disabled={parameters.current_page >= parameters.last_page}
                                onClick={() =>
                                    router.get('/pelayanan-penunjang/laboratorium-master', {
                                        cari,
                                        page: parameters.current_page + 1,
                                    })
                                }
                            >
                                Berikutnya
                            </Button>
                        </div>
                    </div>
                )}
            </div>

            <Dialog open={dialogParameter} onOpenChange={setDialogParameter}>
                <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-lg">
                    <DialogHeader>
                        <DialogTitle>{form.data.id === 0 ? 'Tambah Parameter' : 'Ubah Parameter'}</DialogTitle>
                        <DialogDescription>Nilai rujukan diisi terpisah lewat tombol Rentang pada tiap parameter.</DialogDescription>
                    </DialogHeader>

                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            kirimParameter();
                        }}
                        className="space-y-4"
                    >
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div>
                                <Label htmlFor="kode">Kode</Label>
                                <Input id="kode" value={form.data.kode} onChange={(e) => form.setData('kode', e.target.value)} className="mt-1" />
                                {form.errors.kode && <p className="mt-1 text-sm text-destructive">{form.errors.kode}</p>}
                            </div>
                            <div>
                                <Label htmlFor="nama">Nama</Label>
                                <Input id="nama" value={form.data.nama} onChange={(e) => form.setData('nama', e.target.value)} className="mt-1" />
                                {form.errors.nama && <p className="mt-1 text-sm text-destructive">{form.errors.nama}</p>}
                            </div>
                        </div>

                        <div className="grid gap-4 sm:grid-cols-3">
                            <div>
                                <Label htmlFor="satuan">Satuan</Label>
                                <Input
                                    id="satuan"
                                    value={form.data.satuan}
                                    onChange={(e) => form.setData('satuan', e.target.value)}
                                    disabled={!form.data.numerik}
                                    className="mt-1"
                                />
                                {form.errors.satuan && <p className="mt-1 text-sm text-destructive">{form.errors.satuan}</p>}
                            </div>
                            <div>
                                <Label htmlFor="loinc">LOINC</Label>
                                <Input id="loinc" value={form.data.loinc} onChange={(e) => form.setData('loinc', e.target.value)} className="mt-1" />
                            </div>
                            <div>
                                <Label htmlFor="urutan">Urutan</Label>
                                <Input
                                    id="urutan"
                                    type="number"
                                    value={form.data.urutan}
                                    onChange={(e) => form.setData('urutan', e.target.value)}
                                    className="mt-1"
                                />
                            </div>
                        </div>

                        <div>
                            <Label htmlFor="metode">Metode</Label>
                            <Input id="metode" value={form.data.metode} onChange={(e) => form.setData('metode', e.target.value)} className="mt-1" />
                        </div>

                        <label className="flex items-center gap-2 text-sm">
                            <Checkbox checked={form.data.numerik} onCheckedChange={(v) => form.setData('numerik', v === true)} />
                            Parameter numerik (dinilai terhadap rentang)
                        </label>

                        <label className="flex items-center gap-2 text-sm">
                            <Checkbox checked={form.data.aktif} onCheckedChange={(v) => form.setData('aktif', v === true)} />
                            Aktif
                        </label>

                        <DialogFooter>
                            <Button type="button" variant="outline" onClick={() => setDialogParameter(false)}>
                                Batal
                            </Button>
                            <Button type="submit" disabled={form.processing}>
                                {form.processing ? 'Menyimpan...' : 'Simpan'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            <Dialog open={dialogRentang !== null} onOpenChange={(v) => !v && setDialogRentang(null)}>
                <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
                    <DialogHeader>
                        <DialogTitle>{rentangEdit ? 'Ubah Rentang Rujukan' : 'Tambah Rentang Rujukan'}</DialogTitle>
                        <DialogDescription>Ambang kritis berada di luar rentang normal. Catat sumber angka pada kolom Sumber.</DialogDescription>
                    </DialogHeader>

                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            kirimRentang();
                        }}
                        className="space-y-4"
                    >
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div>
                                <Label>Jenis Kelamin</Label>
                                <Select value={rentangForm.data.jenis_kelamin} onValueChange={(v) => rentangForm.setData('jenis_kelamin', v)}>
                                    <SelectTrigger className="mt-1">
                                        <SelectValue placeholder="Semua jenis kelamin" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value={SEMUA_GENDER}>Semua jenis kelamin</SelectItem>
                                        <SelectItem value="L">Laki-laki</SelectItem>
                                        <SelectItem value="P">Perempuan</SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                            <div>
                                <Label>Catatan Sumber</Label>
                                <Input
                                    value={rentangForm.data.catatan}
                                    onChange={(e) => rentangForm.setData('catatan', e.target.value)}
                                    placeholder="Contoh: Pedoman Laboratorium 2023 hal. 42"
                                    className="mt-1"
                                />
                            </div>
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div>
                                <Label>Usia Minimal (bulan)</Label>
                                <Input
                                    type="number"
                                    value={rentangForm.data.usia_min_bulan}
                                    onChange={(e) => rentangForm.setData('usia_min_bulan', e.target.value)}
                                    className="mt-1"
                                />
                                {rentangForm.errors.usia_min_bulan && (
                                    <p className="mt-1 text-sm text-destructive">{rentangForm.errors.usia_min_bulan}</p>
                                )}
                            </div>
                            <div>
                                <Label>Usia Maksimal (bulan)</Label>
                                <Input
                                    type="number"
                                    value={rentangForm.data.usia_max_bulan}
                                    onChange={(e) => rentangForm.setData('usia_max_bulan', e.target.value)}
                                    className="mt-1"
                                />
                                {rentangForm.errors.usia_max_bulan && (
                                    <p className="mt-1 text-sm text-destructive">{rentangForm.errors.usia_max_bulan}</p>
                                )}
                            </div>
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="rounded-md border p-3">
                                <p className="mb-2 text-sm font-semibold">Rentang Normal</p>
                                <div className="grid gap-2 sm:grid-cols-2">
                                    <div>
                                        <Label>Minimal</Label>
                                        <Input
                                            value={rentangForm.data.nilai_min}
                                            onChange={(e) => rentangForm.setData('nilai_min', e.target.value)}
                                            className="mt-1"
                                        />
                                    </div>
                                    <div>
                                        <Label>Maksimal</Label>
                                        <Input
                                            value={rentangForm.data.nilai_max}
                                            onChange={(e) => rentangForm.setData('nilai_max', e.target.value)}
                                            className="mt-1"
                                        />
                                    </div>
                                </div>
                                {rentangForm.errors.nilai_max && <p className="mt-1 text-sm text-destructive">{rentangForm.errors.nilai_max}</p>}
                            </div>

                            <div className="rounded-md border p-3">
                                <p className="mb-2 text-sm font-semibold">Ambang Kritis</p>
                                <div className="grid gap-2 sm:grid-cols-2">
                                    <div>
                                        <Label>Bawah</Label>
                                        <Input
                                            value={rentangForm.data.nilai_min_kritis}
                                            onChange={(e) => rentangForm.setData('nilai_min_kritis', e.target.value)}
                                            className="mt-1"
                                        />
                                    </div>
                                    <div>
                                        <Label>Atas</Label>
                                        <Input
                                            value={rentangForm.data.nilai_max_kritis}
                                            onChange={(e) => rentangForm.setData('nilai_max_kritis', e.target.value)}
                                            className="mt-1"
                                        />
                                    </div>
                                </div>
                                {rentangForm.errors.nilai_min_kritis && (
                                    <p className="mt-1 text-sm text-destructive">{rentangForm.errors.nilai_min_kritis}</p>
                                )}
                                {rentangForm.errors.nilai_max_kritis && (
                                    <p className="mt-1 text-sm text-destructive">{rentangForm.errors.nilai_max_kritis}</p>
                                )}
                            </div>
                        </div>

                        <label className="flex items-center gap-2 text-sm">
                            <Checkbox checked={rentangForm.data.aktif} onCheckedChange={(v) => rentangForm.setData('aktif', v === true)} />
                            Aktif
                        </label>

                        <DialogFooter>
                            <Button type="button" variant="outline" onClick={() => setDialogRentang(null)}>
                                Batal
                            </Button>
                            <Button type="submit" disabled={rentangForm.processing}>
                                {rentangForm.processing ? 'Menyimpan...' : 'Simpan Rentang'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </>
    );
}


export default function BungkusMaster(props: Record<string, unknown>): React.JSX.Element {
    const isi = Master();
    return (
            <AppLayout>
                <div className="flex h-full min-0 flex-1 flex-col gap-4 p-4">
                    {isi}
                </div>
            </AppLayout>
        );
}