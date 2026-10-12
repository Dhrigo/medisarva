import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import CpptTimeline from '@/components/CpptTimeline';
import AppLayout from '@/layouts/app-layout';
import type { BreadcrumbItem } from '@/types';
import { Head, router, usePage } from '@inertiajs/react';
import { ArrowLeft, User } from 'lucide-react';
import { format } from 'date-fns';
import { id } from 'date-fns/locale';

interface Pasien {
    id: number;
    no_rm: string;
    nik?: string;
    nama: string;
    tanggal_lahir: string;
    seks?: string;
    telepon: string;
    alamat?: string;
}

interface CpptEntry {
    id: number | string;
    nomor_register: string;
    tanggal_waktu: string;
    profesi: 'perawat' | 'dokter' | 'apoteker' | 'ahli_gizi' | 'fisioterapis';
    aksi?: 'tambah' | 'edit' | string | null;
    nama_dokter?: string | null;
    nama_perawat?: string | null;
    nama_klinik?: string | null;
    catatan_tambahan?: string;
    soap_details: Array<{
        id?: number | string;
        tipe_soap: 'subjective' | 'objective' | 'assessment' | 'plan';
        content: string;
    }>;
    history?: any;
    data?: any;
}

interface PageProps {
    pasien: Pasien;
    entries: CpptEntry[];
}

export default function RiwayatPasien() {
    const { pasien, entries } = usePage().props as unknown as PageProps;

    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Pasien', href: '/pasien' },
        { title: 'Riwayat Pasien', href: `/pasien/riwayat/${pasien.no_rm}` },
    ];

    const calculateAge = (birthDate: string) => {
        const today = new Date();
        const birth = new Date(birthDate);
        let age = today.getFullYear() - birth.getFullYear();
        const monthDiff = today.getMonth() - birth.getMonth();
        
        if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birth.getDate())) {
            age--;
        }
        
        return age;
    };

    const getGenderLabel = (seks?: string) => {
        if (seks === '1') return 'Laki-laki';
        if (seks === '2') return 'Perempuan';
        return '-';
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={`Riwayat Pasien - ${pasien.nama}`} />
            <div className="space-y-6 p-6">
                {/* Header dengan info pasien */}
                <div className="flex items-center justify-between">
                    <div className="flex items-center gap-4">
                        <Button
                            variant="outline"
                            size="sm"
                            onClick={() => router.visit('/pasien')}
                            className="flex items-center gap-2"
                        >
                            <ArrowLeft className="h-4 w-4" />
                            Kembali
                        </Button>
                        <div>
                            <h1 className="text-2xl font-bold">Riwayat Pasien</h1>
                            <p className="text-sm text-muted-foreground">
                                Riwayat pemeriksaan dan pelayanan pasien
                            </p>
                        </div>
                    </div>
                </div>

                {/* Card Info Pasien */}
                <Card className="rounded-2xl shadow-md">
                    <CardHeader className="pb-3">
                        <CardTitle className="flex items-center gap-2">
                            <User className="h-5 w-5" />
                            Informasi Pasien
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div className="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
                            <div>
                                <p className="text-sm font-medium text-muted-foreground">No. RM</p>
                                <p className="text-lg font-semibold">{pasien.no_rm}</p>
                            </div>
                            <div>
                                <p className="text-sm font-medium text-muted-foreground">Nama Pasien</p>
                                <p className="text-lg font-semibold">{pasien.nama}</p>
                            </div>
                            <div>
                                <p className="text-sm font-medium text-muted-foreground">NIK</p>
                                <p className="text-lg font-semibold">{pasien.nik || '-'}</p>
                            </div>
                            <div>
                                <p className="text-sm font-medium text-muted-foreground">Jenis Kelamin</p>
                                <p className="text-lg font-semibold">{getGenderLabel(pasien.seks)}</p>
                            </div>
                            <div>
                                <p className="text-sm font-medium text-muted-foreground">Tanggal Lahir</p>
                                <p className="text-lg font-semibold">
                                    {pasien.tanggal_lahir
                                        ? format(new Date(pasien.tanggal_lahir), 'dd MMMM yyyy', { locale: id })
                                        : '-'}
                                </p>
                            </div>
                            <div>
                                <p className="text-sm font-medium text-muted-foreground">Usia</p>
                                <p className="text-lg font-semibold">
                                    {pasien.tanggal_lahir ? `${calculateAge(pasien.tanggal_lahir)} tahun` : '-'}
                                </p>
                            </div>
                            <div>
                                <p className="text-sm font-medium text-muted-foreground">Telepon</p>
                                <p className="text-lg font-semibold">{pasien.telepon || '-'}</p>
                            </div>
                            <div>
                                <p className="text-sm font-medium text-muted-foreground">Alamat</p>
                                <p className="text-lg font-semibold">{pasien.alamat || '-'}</p>
                            </div>
                        </div>
                    </CardContent>
                </Card>

                {/* CPPT Timeline */}
                <Card className="rounded-2xl shadow-md">
                    <CardHeader>
                        <CardTitle>Timeline Riwayat Pemeriksaan (CPPT)</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <CpptTimeline nomor_register={pasien.no_rm} entries={entries} loading={false} />
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}
