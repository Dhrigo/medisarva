import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import SignaturePad from '@/components/SignaturePad';
import ThemeToggle from '@/components/ThemeToggle';
import { Head, router } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';
import { FileText, Smile, Check } from 'lucide-react';
import React from 'react';
import { toast, Toaster } from 'sonner';

type Obat = {
    nama_obat: string;
    jumlah_diberikan: string | number;
    instruksi: string;
    signa: string;
    satuan_gudang: string;
    satuan_signa: string;
    penggunaan: string;
};

type Patient = {
    no_rawat: string;
    nama: string;
    no_rm: string;
    alamat: string;
    telepon: string;
    tanggal_lahir: string | null;
    dokter: string;
    poli: string;
    created_at: string;
    obats: Obat[];
    signature?: string | null;
    statements?: string[] | null;
};

interface Props {
    title: string;
    patient?: Patient;
}

function CopyResepViewer({ title, patient }: Props) {
    const [signatureData, setSignatureData] = React.useState<string>('');
    const [isQueueMode, setIsQueueMode] = React.useState(false);
    const [isSubmitted, setIsSubmitted] = React.useState(false);
    const [previousNoRawat, setPreviousNoRawat] = React.useState<string | null>(null);

    // Check if running in queue mode (no specific no_rawat in URL)
    React.useEffect(() => {
        const params = new URLSearchParams(window.location.search);
        const hasNoRawat = params.has('no_rawat');
        setIsQueueMode(!hasNoRawat);
    }, []);

    // Auto-refresh removed as per user request
    // React.useEffect(() => {
    //     const interval = setInterval(() => {
    //         // Reload patient data without full page refresh
    //         router.reload({ only: ['patient'] });
    //     }, 2000); // Refresh every 2 seconds
    //
    //     return () => clearInterval(interval);
    // }, []);


    const [checkedStatements, setCheckedStatements] = React.useState<string[]>([]);

    // Load signature and statements when component mounts or patient changes
    React.useEffect(() => {
        if (patient?.no_rawat) {
            // Check if this is a new patient
            const isNewPatient = previousNoRawat !== null && previousNoRawat !== patient.no_rawat;

            // Load from DB (patient prop)
            if (patient.signature) {
                setSignatureData(patient.signature);
                if (isNewPatient) {
                    setIsSubmitted(true);
                }
            } else {
                setSignatureData('');
                setIsSubmitted(false);
            }

            if (patient.statements && Array.isArray(patient.statements)) {
                setCheckedStatements(patient.statements);
            } else {
                setCheckedStatements([]);
            }

            // Update previous no_rawat
            setPreviousNoRawat(patient.no_rawat);
        }
    }, [patient?.no_rawat, patient?.signature, patient?.statements, previousNoRawat]);

    // Auto-close overlay and reset after 10 seconds
    React.useEffect(() => {
        if (!isSubmitted) return;

        const timer = setTimeout(() => {
            setIsSubmitted(false);
            // Clear patient data by reloading without patient
            if (isQueueMode) {
                // In queue mode, just close overlay and wait for next patient
                setSignatureData('');
                setPreviousNoRawat(null);
            }
        }, 10000); // 10 seconds

        return () => clearTimeout(timer);
    }, [isSubmitted, isQueueMode]);

    const handleSaveSignature = async (dataUrl: string) => {
        if (!patient?.no_rawat) {
            toast.error('No rawat tidak ditemukan');
            return;
        }

        try {
            const csrfToken = (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content || '';
            
            await fetch('/apotek/set-active-patient', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({
                    no_rawat: patient.no_rawat,
                    signature: dataUrl,
                    statements: checkedStatements
                })
            });

            setSignatureData(dataUrl);
            setIsSubmitted(true);
            toast.success('Tanda tangan berhasil disimpan ke database');
        } catch (error) {
            console.error('Failed to save signature', error);
            toast.error('Gagal menyimpan tanda tangan');
        }
    };

    const handleCheckboxChange = (item: string, checked: boolean) => {
         if (checked) {
             setCheckedStatements(prev => [...prev, item]);
         } else {
             setCheckedStatements(prev => prev.filter(i => i !== item));
         }
    };

    if (!patient) {
        return (
            <>
                <Head title={title || 'Copy Resep Viewer'} />
                <Toaster position="top-right" richColors />
                <div className="flex min-h-screen items-center justify-center bg-background p-6">
                    <div className="text-center animate-pulse">
                        <FileText className="mx-auto h-12 w-12 text-muted-foreground/50" />
                        <h3 className="mt-4 text-lg font-semibold">Menunggu Data Pasien</h3>
                        <p className="mt-2 text-sm text-muted-foreground">
                            {isQueueMode
                                ? "Silakan pilih pasien di dashboard Apotek untuk menampilkan data di sini..."
                                : "Data resep tidak ditemukan. Silakan akses dari halaman transaksi apotek."}
                        </p>
                    </div>
                </div>
            </>
        );
    }

    return (
        <>
            <Head title={`${title} - ${patient.nama}`} />
            <Toaster position="top-right" richColors />

            {/* Thank You Overlay */}
            <div
                onClick={() => setIsSubmitted(false)}
                className={`fixed inset-0 z-[9999] flex flex-col items-center justify-center bg-background transition-all duration-700 ease-in-out cursor-pointer ${isSubmitted
                    ? 'translate-y-0 opacity-100 visible'
                    : '-translate-y-full opacity-0 invisible'
                    }`}
            >
                <div
                    className="flex flex-col items-center justify-center space-y-4 text-center p-6 animate-in fade-in zoom-in duration-500 delay-300 cursor-default"
                >
                    <div className="rounded-full bg-muted p-6 shadow-sm">
                        <Smile className="h-16 w-16 text-green-600 dark:text-green-400" />
                    </div>
                    <div className="space-y-2">
                        <h2 className="text-3xl font-bold tracking-tight">Terima Kasih</h2>
                        <p className="text-muted-foreground text-lg max-w-[600px]">
                            Atas kunjungan Anda di Klinik kami.
                            <br />
                            <span className="font-medium text-primary">Semoga Lekas Sembuh!</span>
                        </p>
                    </div>

                    <button
                        onClick={(e) => {
                            e.stopPropagation();
                            setIsSubmitted(false);
                        }}
                        className="mt-8 inline-flex items-center justify-center rounded-md bg-primary px-8 py-2 text-sm font-medium text-primary-foreground shadow transition-colors hover:bg-primary/90 focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring disabled:pointer-events-none disabled:opacity-50"
                    >
                        Kembali
                    </button>
                </div>
            </div>

            <div className="min-h-screen bg-background p-6">
                <Card>
                    <CardHeader>
                        <div className="flex items-start justify-between">
                            <div>
                                <div className="flex items-center gap-2">
                                    <CardTitle>Copy Resep Viewer</CardTitle>
                                </div>
                                <p className="mt-1 text-sm text-muted-foreground">
                                    Pasien: <span className="font-medium">{patient.nama}</span> ({patient.no_rm})
                                </p>
                            </div>
                            <div className="flex items-center gap-2">
                                <button
                                    onClick={() => router.reload({ only: ['patient'] })}
                                    className="inline-flex h-9 items-center justify-center rounded-md border border-input bg-background px-4 py-2 text-sm font-medium shadow-sm transition-colors hover:bg-accent hover:text-accent-foreground focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring disabled:pointer-events-none disabled:opacity-50"
                                    title="Klik untuk menyegarkan data"
                                >
                                    <FileText className="mr-2 h-4 w-4" />
                                    Refresh Data
                                </button>
                                <ThemeToggle />
                            </div>
                        </div>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        <div className="grid grid-cols-1 gap-6 md:grid-cols-12 items-stretch h-full">
                            {/* Left Column: Info Pasien & Nama Obat (Unified in one box) */}
                            <div className="md:col-span-7 flex flex-col h-full">
                                <Card className="border-muted/40 shadow-sm flex-1 flex flex-col overflow-hidden">
                                    <div className="p-4 border-b bg-gradient-to-b from-muted/30 to-muted/5">
                                        <CardTitle className="flex items-center gap-2 text-base">
                                            <FileText className="h-4 w-4" />
                                            Nama Obat
                                        </CardTitle>
                                    </div>
                                    <CardContent className="p-4 flex-1 flex flex-col gap-6">

                                        {/* Table Section - Filling remaining space */}
                                        <div className="flex-1 flex flex-col min-h-0">
                                            <div className="overflow-hidden rounded-lg border flex-1 flex flex-col">
                                                <div className="overflow-auto h-full scrollbar-thin scrollbar-thumb-rounded scrollbar-thumb-muted">
                                                    <table className="w-full text-sm md:text-lg lg:text-xl">
                                                        <thead className="bg-muted/50 border-b sticky top-0 z-10">
                                                            <tr>
                                                                <th className="p-3 md:p-4 lg:p-5 text-left font-bold text-muted-foreground text-sm md:text-base lg:text-lg w-[40px] md:w-[60px]">No</th>
                                                                <th className="p-3 md:p-4 lg:p-5 text-left font-bold text-muted-foreground text-sm md:text-base lg:text-lg">Nama Obat</th>
                                                                <th className="p-3 md:p-4 lg:p-5 text-left font-bold text-muted-foreground text-sm md:text-base lg:text-lg">Jml</th>
                                                                <th className="p-3 md:p-4 lg:p-5 text-left font-bold text-muted-foreground text-sm md:text-base lg:text-lg">Aturan Pakai</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody className="divide-y bg-card">
                                                            {patient.obats && patient.obats.length > 0 ? (
                                                                patient.obats.map((obat, idx) => (
                                                                    <tr key={idx} className="hover:bg-muted/20">
                                                                        <td className="p-3 md:p-4 lg:p-5 text-sm md:text-base lg:text-lg font-medium text-muted-foreground">{idx + 1}</td>
                                                                        <td className="p-3 md:p-4 lg:p-5 font-bold text-lg md:text-xl lg:text-2xl">{obat.nama_obat}</td>
                                                                        <td className="p-3 md:p-4 lg:p-5 whitespace-nowrap text-sm md:text-lg lg:text-xl font-semibold">
                                                                            {obat.jumlah_diberikan} {obat.satuan_gudang}
                                                                        </td>
                                                                        <td className="p-3 md:p-4 lg:p-5">
                                                                            <div className="font-bold text-sm md:text-lg lg:text-xl">{obat.signa}</div>
                                                                            <div className="text-xs md:text-sm lg:text-lg text-muted-foreground italic mt-1">{obat.instruksi}</div>
                                                                        </td>
                                                                    </tr>
                                                                ))
                                                            ) : (
                                                                <tr>
                                                                    <td colSpan={4} className="p-6 md:p-8 text-center text-muted-foreground text-base md:text-lg">
                                                                        Tidak ada data obat
                                                                    </td>
                                                                </tr>
                                                            )}
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>
                                        </div>
                                    </CardContent>
                                </Card>
                            </div>

                            {/* Right Column: Pemahaman & Tanda Tangan (5 Cols) */}
                            <div className="md:col-span-5 flex flex-col gap-6">
                                {/* Box 4: Tanda Tangan Pasien (Now Top) */}
                                <Card className="border-muted/40 shadow-sm flex-1 overflow-hidden">
                                    <div className="p-4 border-b bg-gradient-to-b from-muted/30 to-muted/5">
                                        <CardTitle className="text-base">Tanda Tangan Pasien</CardTitle>
                                    </div>
                                    <CardContent className="h-full">
                                        <div className="h-full">
                                            <SignaturePad
                                                onSave={handleSaveSignature}
                                                className="h-full w-full min-h-[300px]"
                                                hideHeader={true}
                                            />
                                        </div>
                                    </CardContent>
                                </Card>

                                {/* Box 2: Pemahaman Informasi (Now Bottom) */}
                                <Card className="border-muted/40 shadow-sm flex-none overflow-hidden">
                                    <CardContent>
                                        <div className="rounded-md bg-muted/10 p-4">
                                            <p className="mb-4 text-lg font-bold text-green-800 dark:text-green-300 md:text-xl lg:text-2xl">
                                                Saya telah menerima obat dan memahami informasi yang diberikan, meliputi:
                                            </p>
                                            <ul className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                                {[
                                                    'Nama dan dosis obat',
                                                    'Indikasi dan cara kerja obat',
                                                    'Jumlah obat yang diterima',
                                                    'Jumlah dan isi racikan sesuai',
                                                    'Efek samping obat',
                                                    'Penyimpanan obat',
                                                    'Expiry Date Obat',
                                                    'Copy resep'
                                                ].map((item, i) => (
                                                    <li key={i} className="flex items-center gap-3">
                                                        <input
                                                            type="checkbox"
                                                            id={`stmt-${i}`}
                                                            className="h-5 w-5 rounded border-gray-300 text-primary focus:ring-primary"
                                                            checked={checkedStatements.includes(item)}
                                                            onChange={(e) => handleCheckboxChange(item, e.target.checked)}
                                                        />
                                                        <label htmlFor={`stmt-${i}`} className="text-muted-foreground text-base font-medium md:text-lg cursor-pointer select-none">
                                                            {item}
                                                        </label>
                                                    </li>
                                                ))}
                                            </ul>
                                        </div>
                                    </CardContent>
                                </Card>
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}


export default function BungkusCopyResepViewer(props: Record<string, unknown>): React.JSX.Element {
    const isi = CopyResepViewer(props as never);
    return (
            <AppLayout>
                <div className="flex h-full min-0 flex-1 flex-col gap-4 p-4">
                    {isi}
                </div>
            </AppLayout>
        );
}