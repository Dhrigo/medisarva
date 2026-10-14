import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/app-layout';
import { Head, usePage } from '@inertiajs/react';
import { BedDouble } from 'lucide-react';

interface Indikator {
    id: number;
    tanggal: string;
    total_bed: number;
    terisi: number;
    masuk: number;
    keluar: number;
    mati: number;
    bor: number | null;
    alos: number | null;
    toi: number | null;
    bto: number | null;
}

interface Ringkasan {
    bor: number;
    alos: number;
    toi: number;
    bto: number;
}

interface PageProps {
    indikator: Indikator[];
    ringkasan: Ringkasan;
}

const angka = (v: number | null): string => Number(v ?? 0).toFixed(2);

function Index() {
    const { indikator, ringkasan } = usePage().props as unknown as PageProps;
    const baris = indikator ?? [];

    const kartu: Array<{ judul: string; nilai: string; satuan: string }> = [
        { judul: 'Rata-rata BOR', nilai: angka(ringkasan?.bor), satuan: '%' },
        { judul: 'Rata-rata ALOS', nilai: angka(ringkasan?.alos), satuan: 'hari' },
        { judul: 'Rata-rata TOI', nilai: angka(ringkasan?.toi), satuan: 'hari' },
        { judul: 'Rata-rata BTO', nilai: angka(ringkasan?.bto), satuan: 'kali' },
    ];

    return (
        <>
            <Head title="Dasbor BOR" />

            <div className="space-y-4">
                <div>
                    <h1 className="flex items-center gap-2 text-2xl font-semibold">
                        <BedDouble className="h-6 w-6" />
                        Dasbor BOR
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Hunian 30 hari terakhir dari tempat tidur rawat inap.
                    </p>
                </div>

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    {kartu.map((k) => (
                        <Card key={k.judul}>
                            <CardHeader>
                                <CardTitle className="text-sm font-medium text-muted-foreground">
                                    {k.judul}
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="pt-6">
                                <p className="text-2xl font-semibold">
                                    {k.nilai}
                                    <span className="ml-1 text-sm font-normal text-muted-foreground">
                                        {k.satuan}
                                    </span>
                                </p>
                            </CardContent>
                        </Card>
                    ))}
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">Indikator Harian</CardTitle>
                    </CardHeader>
                    <CardContent className="pt-6">
                        {baris.length === 0 ? (
                            <p className="text-sm text-muted-foreground">Belum ada indikator hunian.</p>
                        ) : (
                            <div className="overflow-x-auto">
                                <table className="w-full border-collapse border">
                                    <thead>
                                        <tr className="border-b bg-muted/40">
                                            <th className="border p-2 text-center text-sm font-semibold">Tanggal</th>
                                            <th className="border p-2 text-center text-sm font-semibold">Bed</th>
                                            <th className="border p-2 text-center text-sm font-semibold">Terisi</th>
                                            <th className="border p-2 text-center text-sm font-semibold">BOR (%)</th>
                                            <th className="border p-2 text-center text-sm font-semibold">ALOS</th>
                                            <th className="border p-2 text-center text-sm font-semibold">TOI</th>
                                            <th className="border p-2 text-center text-sm font-semibold">BTO</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {baris.map((r) => (
                                            <tr key={r.id} className="border-b hover:bg-muted/20">
                                                <td className="border p-2 text-center text-sm">{r.tanggal}</td>
                                                <td className="border p-2 text-center text-sm">{r.total_bed}</td>
                                                <td className="border p-2 text-center text-sm">{r.terisi}</td>
                                                <td className="border p-2 text-center text-sm">{angka(r.bor)}</td>
                                                <td className="border p-2 text-center text-sm">{angka(r.alos)}</td>
                                                <td className="border p-2 text-center text-sm">{angka(r.toi)}</td>
                                                <td className="border p-2 text-center text-sm">{angka(r.bto)}</td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

export default function BungkusIndex(props: Record<string, unknown>): React.JSX.Element {
    void props;
    const isi = Index();
    return (
        <AppLayout>
            <div className="flex h-full min-0 flex-1 flex-col gap-4 p-4">{isi}</div>
        </AppLayout>
    );
}
