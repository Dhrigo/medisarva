import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Head, router, usePage } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';

interface Triase {
    id: number;
    tingkat: string;
    gcs: number | null;
    kesadaran: string | null;
    sistolik: number | null;
    diastolik: number | null;
    final: boolean;
    pasien: { nama: string; no_rm: string } | null;
}

interface PageProps {
    triases: {
        data: Triase[];
        last_page: number;
        current_page: number;
        from: number | null;
        to: number | null;
        total: number;
    };
    filters: { tingkat: string };
}

const TINGKAT: Record<string, { label: string; warna: string }> = {
    resusitasi: { label: 'Resusitasi', warna: 'bg-red-100 text-red-800' },
    emergency: { label: 'Emergency', warna: 'bg-orange-100 text-orange-800' },
    urgent: { label: 'Urgent', warna: 'bg-amber-100 text-amber-800' },
    less_urgent: { label: 'Less Urgent', warna: 'bg-emerald-100 text-emerald-800' },
    non_urgent: { label: 'Non Urgent', warna: 'bg-blue-100 text-blue-800' },
    doa: { label: 'Doa', warna: 'bg-gray-100 text-gray-800' },
};

function Index() {
    const { triases, filters } = usePage().props as unknown as PageProps;

    return (
        <>
            <Head title="Triase IGD" />

            <div className="space-y-4">
                <div>
                    <h1 className="text-2xl font-semibold">Triase IGD</h1>
                    <p className="text-sm text-muted-foreground">
                        GCS dihitung server dari komponen mata, verbal, dan motorik
                    </p>
                </div>

                <div className="flex flex-wrap gap-2">
                    {Object.entries(TINGKAT).map(([nilai, info]) => (
                        <Button
                            key={nilai}
                            size="sm"
                            variant={filters.tingkat === nilai ? 'default' : 'outline'}
                            onClick={() => router.get('/igd/triase', { tingkat: nilai })}
                        >
                            {info.label}
                        </Button>
                    ))}
                </div>

                {triases.data.length === 0 ? (
                    <Card>
                        <CardContent className="pt-6 text-sm text-muted-foreground">
                            Belum ada catatan triase.
                        </CardContent>
                    </Card>
                ) : (
                    <Card>
                        <CardContent className="pt-6">
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Pasien</TableHead>
                                        <TableHead>Tingkat</TableHead>
                                        <TableHead>GCS</TableHead>
                                        <TableHead>Kesadaran</TableHead>
                                        <TableHead>Tensi</TableHead>
                                        <TableHead>Status</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {triases.data.map((baris) => {
                                        const info = TINGKAT[baris.tingkat] ?? { label: baris.tingkat, warna: '' };

                                        return (
                                            <TableRow key={baris.id}>
                                                <TableCell>
                                                    {baris.pasien?.nama ?? '-'}
                                                    <span className="block text-xs text-muted-foreground">
                                                        {baris.pasien?.no_rm ?? '-'}
                                                    </span>
                                                </TableCell>
                                                <TableCell>
                                                    <Badge className={info.warna}>{info.label}</Badge>
                                                </TableCell>
                                                <TableCell className="font-mono">{baris.gcs ?? '-'}</TableCell>
                                                <TableCell>{baris.kesadaran ?? '-'}</TableCell>
                                                <TableCell className="font-mono">
                                                    {baris.sistolik ?? '-'}/{baris.diastolik ?? '-'}
                                                </TableCell>
                                                <TableCell>
                                                    {baris.final ? (
                                                        <Badge variant="outline">Final</Badge>
                                                    ) : (
                                                        <Badge variant="secondary">Draf</Badge>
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