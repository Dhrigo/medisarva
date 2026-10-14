import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';
import { ArrowLeft, Check, ChevronsUpDown, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { Command, CommandEmpty, CommandGroup, CommandInput, CommandItem, CommandList } from '@/components/ui/command';
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover';
import { cn } from '@/lib/utils';

interface ItemBaru {
    kode_barang: string;
    nama_barang: string;
    qty: string;
    satuan: string;
    ruang_id: string;
    asal_resep: string;
    instruksi: string;
    signa: string;
}

/** Master frekuensi aturan resep (dropdown signa). */
interface FrekuensiResep {
    id: number;
    nama: string;
    tipe?: string | null;
    interval_jam?: number | null;
    kategori?: { nama?: string } | null;
}

interface PendaftaranPilih {
    id: number;
    nomor_register: string;
    tanggal_kujungan?: string | null;
    pasien_id?: number | null;
    dokter_id?: number | null;
    pasien?: { id: number; nama: string; no_rm: string } | null;
    dokter?: { id: number; nama: string } | null;
}

interface DokterPilih {
    id: number;
    nama: string;
}

interface PageProps {
    pendaftaran_id?: number;
    pendaftarans?: PendaftaranPilih[];
    dokters?: DokterPilih[];
    frekuensi_resep?: FrekuensiResep[];
    flash?: { error?: string };
}

const KOSONG: ItemBaru = {
    kode_barang: '',
    nama_barang: '',
    qty: '',
    satuan: 'tablet',
    ruang_id: '',
    asal_resep: 'P',
    instruksi: '',
    signa: '',
};

function Create() {
    const props = usePage().props as unknown as PageProps;
    const daftarPendaftaran = props.pendaftarans ?? [];
    const daftarDokter = props.dokters ?? [];

    const { data, setData, post, processing, errors } = useForm({
        pendaftaran_id: String(props.pendaftaran_id ?? ''),
        pasien_id: '',
        dokter_id: '',
        tanggal: new Date().toISOString().slice(0, 16),
        formularium: 3,
        items: [{ ...KOSONG }] as ItemBaru[],
    });

    const [bukaPicker, setBukaPicker] = useState(false);
    const terpilih = daftarPendaftaran.find((p) => String(p.id) === String(data.pendaftaran_id));

    const pilihPendaftaran = (id: string) => {
        const p = daftarPendaftaran.find((x) => String(x.id) === id);
        setData('pendaftaran_id', id);
        // ID pasien & dokter terisi otomatis dari pendaftaran yang dipilih.
        setData('pasien_id', p?.pasien?.id != null ? String(p.pasien.id) : p?.pasien_id != null ? String(p.pasien_id) : '');
        setData('dokter_id', p?.dokter?.id != null ? String(p.dokter.id) : p?.dokter_id != null ? String(p.dokter_id) : '');
        setBukaPicker(false);
    };

    const [showError, setShowError] = useState(false);

    const tambahItem = () => {
        setData('items', [...data.items, { ...KOSONG }]);
        setShowError(false);
    };

    const ubahItem = (index: number, kolom: keyof ItemBaru, nilai: string) => {
        setData(
            'items',
            data.items.map((item, i) => (i === index ? { ...item, [kolom]: nilai } : item)),
        );
        setShowError(false);
    };

    const hapusItem = (index: number) => {
        setData(
            'items',
            data.items.filter((_, i) => i !== index),
        );
    };

    const kirim = (e: React.FormEvent) => {
        e.preventDefault();
        post('/apotek/resep');
    };

    return (
        <>
            <Head title="Resep Baru" />

            <form onSubmit={kirim} className="space-y-4">
                <Button type="button" variant="ghost" asChild>
                    <Link href="/apotek/resep">
                        <ArrowLeft className="mr-2 h-4 w-4" />
                        Kembali
                    </Link>
                </Button>

                <div>
                    <h1 className="text-2xl font-semibold">Resep Baru</h1>
                    <p className="text-sm text-muted-foreground">Resep disimpan sebagai draf. Aturan keselamatan obat diperiksa saat verifikasi.</p>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">Data Resep</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-4 pt-6">
                        <div className="grid gap-4 sm:grid-cols-3">
                            <div>
                                <Label>Pendaftaran</Label>
                                <Popover open={bukaPicker} onOpenChange={setBukaPicker}>
                                    <PopoverTrigger asChild>
                                        <Button type="button" variant="outline" role="combobox" className="mt-1 w-full justify-between font-normal">
                                            {terpilih
                                                ? `${terpilih.nomor_register} — ${terpilih.pasien?.nama ?? ''}`
                                                : 'Pilih pendaftaran...'}
                                            <ChevronsUpDown className="ml-2 h-4 w-4 shrink-0 opacity-50" />
                                        </Button>
                                    </PopoverTrigger>
                                    <PopoverContent className="w-[320px] p-0" align="start">
                                        <Command>
                                            <CommandInput placeholder="Cari no. register / nama / RM..." />
                                            <CommandList>
                                                <CommandEmpty>Tidak ada pendaftaran ditemukan.</CommandEmpty>
                                                <CommandGroup>
                                                    {daftarPendaftaran.map((p) => (
                                                        <CommandItem
                                                            key={p.id}
                                                            value={`${p.nomor_register} ${p.pasien?.nama ?? ''} ${p.pasien?.no_rm ?? ''}`}
                                                            onSelect={() => pilihPendaftaran(String(p.id))}
                                                        >
                                                            <Check
                                                                className={cn(
                                                                    'mr-2 h-4 w-4',
                                                                    String(data.pendaftaran_id) === String(p.id) ? 'opacity-100' : 'opacity-0',
                                                                )}
                                                            />
                                                            {p.nomor_register} — {p.pasien?.nama ?? '-'}
                                                            {p.pasien?.no_rm ? ` (${p.pasien.no_rm})` : ''}
                                                        </CommandItem>
                                                    ))}
                                                </CommandGroup>
                                            </CommandList>
                                        </Command>
                                    </PopoverContent>
                                </Popover>
                                {errors.pendaftaran_id && <p className="mt-1 text-sm text-destructive">{errors.pendaftaran_id}</p>}
                            </div>
                            <div>
                                <Label>Pasien <span className="font-normal text-muted-foreground">(otomatis)</span></Label>
                                <Input
                                    value={terpilih?.pasien ? `${terpilih.pasien.nama} (${terpilih.pasien.no_rm})` : ''}
                                    readOnly
                                    placeholder="Pilih pendaftaran dulu"
                                    className="mt-1 bg-muted"
                                />
                                {errors.pasien_id && <p className="mt-1 text-sm text-destructive">{errors.pasien_id}</p>}
                            </div>
                            <div>
                                <Label>Dokter <span className="font-normal text-muted-foreground">(otomatis, bisa diubah)</span></Label>
                                <Select
                                    value={data.dokter_id !== '' ? String(data.dokter_id) : 'tanpa'}
                                    onValueChange={(v) => setData('dokter_id', v === 'tanpa' ? '' : v)}
                                >
                                    <SelectTrigger className="mt-1">
                                        <SelectValue placeholder="Pilih dokter" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="tanpa">Tanpa dokter</SelectItem>
                                        {daftarDokter.map((d) => (
                                            <SelectItem key={d.id} value={String(d.id)}>
                                                {d.nama}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div>
                                <Label htmlFor="tanggal">Tanggal</Label>
                                <Input
                                    id="tanggal"
                                    type="datetime-local"
                                    value={data.tanggal}
                                    onChange={(e) => setData('tanggal', e.target.value)}
                                    className="mt-1"
                                />
                                {errors.tanggal && <p className="mt-1 text-sm text-destructive">{errors.tanggal}</p>}
                            </div>
                            <div>
                                <Label htmlFor="formularium">Formularium</Label>
                                <Input
                                    id="formularium"
                                    type="number"
                                    min={1}
                                    max={3}
                                    value={data.formularium}
                                    onChange={(e) => setData('formularium', Number(e.target.value))}
                                    className="mt-1"
                                />
                                {errors.formularium && <p className="mt-1 text-sm text-destructive">{errors.formularium}</p>}
                            </div>
                        </div>
                    </CardContent>
                </Card>

                {data.items.map((item, index) => (
                    <Card key={index}>
                        <CardHeader className="flex flex-row items-center justify-between">
                            <CardTitle className="text-base">Item {index + 1}</CardTitle>
                            {data.items.length > 1 && (
                                <Button type="button" variant="ghost" size="sm" onClick={() => hapusItem(index)}>
                                    <Trash2 className="h-4 w-4" />
                                </Button>
                            )}
                        </CardHeader>
                        <CardContent className="space-y-4 pt-6">
                            <div className="grid gap-4 sm:grid-cols-3">
                                <div>
                                    <Label>Kode Barang</Label>
                                    <Input
                                        value={item.kode_barang}
                                        onChange={(e) => ubahItem(index, 'kode_barang', e.target.value)}
                                        className="mt-1"
                                    />
                                    {errors[`items.${index}.kode_barang`] && (
                                        <p className="mt-1 text-sm text-destructive">{errors[`items.${index}.kode_barang`]}</p>
                                    )}
                                </div>
                                <div>
                                    <Label>Nama Barang</Label>
                                    <Input
                                        value={item.nama_barang}
                                        onChange={(e) => ubahItem(index, 'nama_barang', e.target.value)}
                                        className="mt-1"
                                    />
                                    {errors[`items.${index}.nama_barang`] && (
                                        <p className="mt-1 text-sm text-destructive">{errors[`items.${index}.nama_barang`]}</p>
                                    )}
                                </div>
                                <div>
                                    <Label>Jumlah</Label>
                                    <Input
                                        type="number"
                                        step="any"
                                        value={item.qty}
                                        onChange={(e) => ubahItem(index, 'qty', e.target.value)}
                                        className="mt-1"
                                    />
                                    {errors[`items.${index}.qty`] && <p className="mt-1 text-sm text-destructive">{errors[`items.${index}.qty`]}</p>}
                                </div>
                            </div>

                            <div className="grid gap-4 sm:grid-cols-3">
                                <div>
                                    <Label>Satuan</Label>
                                    <Input value={item.satuan} onChange={(e) => ubahItem(index, 'satuan', e.target.value)} className="mt-1" />
                                </div>
                                <div>
                                    <Label>Ruang</Label>
                                    <Input
                                        type="number"
                                        value={item.ruang_id}
                                        onChange={(e) => ubahItem(index, 'ruang_id', e.target.value)}
                                        className="mt-1"
                                    />
                                </div>
                                <div>
                                    <Label>Asal Resep</Label>
                                    <Input value={item.asal_resep} onChange={(e) => ubahItem(index, 'asal_resep', e.target.value)} className="mt-1" />
                                </div>
                            </div>

                            <div className="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <Label>Instruksi</Label>
                                    <Textarea
                                        value={item.instruksi}
                                        onChange={(e) => ubahItem(index, 'instruksi', e.target.value)}
                                        rows={2}
                                        className="mt-1"
                                    />
                                </div>
                                <div>
                                    <Label>Signa</Label>
                                    <div className="mt-1 flex gap-2">
                                        <Input value={item.signa} onChange={(e) => ubahItem(index, 'signa', e.target.value)} placeholder="ATP atau pilih ke bawah" />
                                        <Select
                                            value=""
                                            onValueChange={(value) => {
                                                const frek = (props.frekuensi_resep ?? []).find((f) => String(f.id) === value);
                                                if (frek) ubahItem(index, 'signa', frek.nama);
                                            }}
                                        >
                                            <SelectTrigger className="w-[160px] shrink-0">
                                                <SelectValue placeholder="Frekuensi" />
                                            </SelectTrigger>
                                            <SelectContent className="max-h-64">
                                                {(props.frekuensi_resep ?? []).length ? (
                                                    (props.frekuensi_resep ?? []).map((f) => (
                                                        <SelectItem key={f.id} value={String(f.id)}>
                                                            {f.nama}
                                                            {f.interval_jam ? ` (${f.interval_jam} jam)` : ''}
                                                        </SelectItem>
                                                    ))
                                                ) : (
                                                    <SelectItem value="no-data" disabled>
                                                        Belum ada master frekuensi
                                                    </SelectItem>
                                                )}
                                            </SelectContent>
                                        </Select>
                                    </div>
                                </div>
                            </div>
                        </CardContent>
                    </Card>
                ))}

                {showError && errors.items && <p className="text-sm text-destructive">{errors.items}</p>}

                <Button type="button" variant="outline" onClick={tambahItem}>
                    <Plus className="mr-2 h-4 w-4" />
                    Tambah Item
                </Button>

                <div className="flex justify-end">
                    <Button type="submit" disabled={processing} onClick={() => setShowError(true)}>
                        {processing ? 'Menyimpan...' : 'Simpan Resep'}
                    </Button>
                </div>
            </form>
        </>
    );
}


export default function BungkusCreate(props: Record<string, unknown>): React.JSX.Element {
    const isi = Create();
    return (
            <AppLayout>
                <div className="flex h-full min-0 flex-1 flex-col gap-4 p-4">
                    {isi}
                </div>
            </AppLayout>
        );
}