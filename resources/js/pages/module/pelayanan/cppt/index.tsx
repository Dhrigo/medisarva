import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { Head, router, usePage } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';
import { useState } from 'react';

interface Cppt {
    id: number;
    status: string;
    subjektif: string | null;
    objektif: string | null;
    asesmen: string | null;
    rencana: string | null;
    oleh: number | null;
    diverifikasi_oleh: number | null;
    diverifikasi_pada: string | null;
    mengoreksi_cppt_id: number | null;
}

interface Pendaftaran {
    id: number;
    nomor_register: string;
    pasien?: { nama: string; no_rm: string } | null;
    dokter_id?: number | null;
}

interface PageProps {
    entri: { data: Cppt[]; current_page: number; last_page: number; total: number; from: number | null; to: number | null };
    pendaftaranId: number;
    pendaftarans: Pendaftaran[];
    flash?: { success?: string; error?: string };
}

function Bagian({ judul, isi }: { judul: string; isi: string | null }) {
    return (
        <div>
            <p className="text-xs font-semibold text-muted-foreground uppercase">{judul}</p>
            <p className="mt-0.5 text-sm whitespace-pre-wrap">{isi ?? '-'}</p>
        </div>
    );
}

function Index() {
    const { entri, pendaftarans, pendaftaranId, flash } = usePage().props as unknown as PageProps;

    const [pilihan, setPilihan] = useState(String(pendaftaranId || ''));
    const [form, setForm] = useState({ subjektif: '', objektif: '', asesmen: '', rencana: '' });

    const simpan = () => {
        router.post('/cppt', { ...form, pendaftaran_id: pilihan });
    };

    const finalkan = (id: number) => {
        router.post(`/cppt/${id}/final`, {}, { preserveScroll: true });
    };

    const koreksi = (id: number) => {
        router.post(`/cppt/${id}/koreksi`, { ...form, pendaftaran_id: pendaftaranId }, { preserveScroll: true });
    };

    return (
        <>
            <Head title="CPPT" />

            <div className="space-y-4">
                <div>
                    <h1 className="text-2xl font-semibold">CPPT</h1>
                    <p className="text-sm text-muted-foreground">
                        Konten final terkunci. Koreksi ditulis sebagai entri baru yang merujuk entri lama.
                    </p>
                </div>

                {flash?.error && <p className="text-sm text-destructive">{flash.error}</p>}

                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">Entri Baru</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-4 pt-6">
                        <div className="max-w-80">
                            <Label>Pendaftaran</Label>
                            <Select value={pilihan} onValueChange={setPilihan}>
                                <SelectTrigger className="mt-1">
                                    <SelectValue placeholder="Pilih pendaftaran" />
                                </SelectTrigger>
                                <SelectContent>
                                    {pendaftarans.map((p) => (
                                        <SelectItem key={p.id} value={String(p.id)}>
                                            {p.nomor_register} — {p.pasien?.nama ?? ''}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>

                        {(['subjektif', 'objektif', 'asesmen', 'rencana'] as const).map((kunci) => (
                            <div key={kunci}>
                                <Label htmlFor={kunci}>{kunci}</Label>
                                <Textarea
                                    id={kunci}
                                    rows={2}
                                    className="mt-1"
                                    value={form[kunci]}
                                    onChange={(e) => setForm((s) => ({ ...s, [kunci]: e.target.value }))}
                                />
                            </div>
                        ))}

                        <Button onClick={simpan} disabled={!pilihan}>
                            Simpan sebagai draf
                        </Button>
                    </CardContent>
                </Card>

                {entri.data.map((baris) => (
                    <Card key={baris.id}>
                        <CardHeader className="flex flex-row items-center justify-between">
                            <CardTitle className="text-base">#{baris.id}</CardTitle>
                            <div className="flex items-center gap-2">
                                {baris.mengoreksi_cppt_id && <Badge variant="outline">Koreksi #{baris.mengoreksi_cppt_id}</Badge>}
                                <Badge variant={baris.status === 'final' ? 'default' : 'secondary'}>{baris.status}</Badge>
                            </div>
                        </CardHeader>
                        <CardContent className="grid gap-3 pt-6 sm:grid-cols-2">
                            <Bagian judul="Subjektif (S)" isi={baris.subjektif} />
                            <Bagian judul="Objektif (O)" isi={baris.objektif} />
                            <Bagian judul="Asesmen (A)" isi={baris.asesmen} />
                            <Bagian judul="Rencana (P)" isi={baris.rencana} />

                            <div className="flex flex-wrap gap-2 sm:col-span-2">
                                {baris.status === 'draf' && (
                                    <Button size="sm" onClick={() => finalkan(baris.id)}>
                                        Finalkan
                                    </Button>
                                )}
                                {baris.status === 'final' && (
                                    <Button size="sm" variant="outline" onClick={() => koreksi(baris.id)} title="Koreksi ditulis sebagai entri baru">
                                        Koreksi
                                    </Button>
                                )}
                            </div>
                        </CardContent>
                    </Card>
                ))}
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