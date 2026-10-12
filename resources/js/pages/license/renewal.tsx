import { Alert, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { csrfToken } from '@/utils/csrf';
import { Head, router } from '@inertiajs/react';
import { AlertCircle, Key, Shield } from 'lucide-react';
import { useState } from 'react';
import { Toaster, toast } from 'sonner';

interface LicenseData {
    license_key?: string;
    license_type?: string;
    end_date?: string;
}

interface Props {
    license_status: string;
    license_message: string;
    license_data?: LicenseData;
    can_renew: boolean;
}

export default function LicenseRenewal({ license_status, license_message, license_data, can_renew }: Props) {
    const [licenseKey, setLicenseKey] = useState('');
    const [loading, setLoading] = useState(false);

    const handleSubmit = async (e: React.FormEvent) => {
        e.preventDefault();

        // Validate license key length
        if (licenseKey.length < 10) {
            toast.error('License key harus minimal 10 karakter', {
                description: 'Silakan periksa kembali license key Anda',
                duration: 5000,
            });
            return;
        }

        setLoading(true);

        try {
            const response = await fetch('/api/license/update', {
                method: 'POST',
                headers: {
                    'X-XSRF-TOKEN': csrfToken(),
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({
                    license_key: licenseKey,
                }),
            });

            const data = await response.json();

            if (data.success) {
                toast.success(data.message || 'License berhasil diperbarui', {
                    description: 'Aplikasi akan diarahkan ke halaman utama',
                    duration: 3000,
                });

                // Redirect ke continue endpoint untuk clear session
                setTimeout(() => {
                    router.post('/license-renewal/continue');
                }, 1500);
            } else {
                // Show more detailed error message from server if available
                toast.error(data.message || 'Gagal memperbarui license', {
                    description: 'Silakan coba lagi atau hubungi support',
                    duration: 5000,
                });
            }
        } catch (error) {
            toast.error('Terjadi kesalahan saat memperbarui license', {
                description: 'Periksa koneksi internet Anda dan coba lagi',
                duration: 5000,
            });
        } finally {
            setLoading(false);
        }
    };

    const getStatusColor = (status: string) => {
        switch (status.toLowerCase()) {
            case 'expired':
                return 'text-red-600 bg-red-50 border-red-200';
            case 'inactive':
                return 'text-gray-600 bg-gray-50 border-gray-200';
            case 'suspended':
                return 'text-orange-600 bg-orange-50 border-orange-200';
            default:
                return 'text-yellow-600 bg-yellow-50 border-yellow-200';
        }
    };

    return (
        <>
            <Head title="License Renewal Required" />
            <Toaster richColors />

            <div className="flex min-h-screen items-center justify-center p-6">
                <Card className="w-full max-w-2xl shadow-2xl">
                    <CardHeader className="space-y-4 text-center">
                        <div className="mx-auto flex h-20 w-20 items-center justify-center rounded-full bg-red-100">
                            <Shield className="h-10 w-10 text-red-600" />
                        </div>
                        <CardTitle className="text-3xl font-bold">License Renewal Required</CardTitle>
                        <CardDescription className="text-base">Aplikasi memerlukan license yang valid untuk dapat digunakan</CardDescription>
                    </CardHeader>

                    <CardContent className="space-y-6">
                        {/* Status Alert */}
                        <Alert className={`border-2 ${getStatusColor(license_status)}`}>
                            <AlertCircle className="h-5 w-5" />
                            <AlertTitle className="text-lg font-semibold">
                                License {license_status.charAt(0).toUpperCase() + license_status.slice(1)}
                            </AlertTitle>
                        </Alert>

                        {/* Current License Info */}
                        {license_data && (
                            <div className="rounded-lg border p-4">
                                <h3 className="mb-3 font-semibold">Informasi License Saat Ini:</h3>
                                <div className="space-y-2 text-sm">
                                    {license_data.license_key && (
                                        <div className="flex justify-between">
                                            <span className="">License Key:</span>
                                            <span className="font-mono">{license_data.license_key}</span>
                                        </div>
                                    )}
                                    {license_data.license_type && (
                                        <div className="flex justify-between">
                                            <span className="">Tipe:</span>
                                            <span className="font-semibold">{license_data.license_type}</span>
                                        </div>
                                    )}
                                    {license_data.end_date && (
                                        <div className="flex justify-between">
                                            <span className="">Berakhir:</span>
                                            <span className="font-semibold text-red-600">{license_data.end_date}</span>
                                        </div>
                                    )}
                                </div>
                            </div>
                        )}

                        {/* Renewal Form */}
                        {can_renew && (
                            <form onSubmit={handleSubmit} className="space-y-4">
                                <div>
                                    <label className="mb-2 block text-sm font-medium">
                                        <Key className="mr-2 inline-block h-4 w-4" />
                                        License Key Baru
                                    </label>
                                    <Input
                                        type="text"
                                        value={licenseKey}
                                        onChange={(e) => setLicenseKey(e.target.value)}
                                        placeholder="Masukkan license key baru"
                                        required
                                        disabled={loading}
                                        className="text-base"
                                    />
                                    <p className="mt-2 text-xs text-gray-500">
                                        License key minimal 10 karakter. Hubungi vendor untuk mendapatkan license key baru
                                    </p>
                                </div>

                                <Button type="submit" disabled={loading || !licenseKey} className="w-full" size="lg">
                                    {loading ? 'Memvalidasi...' : 'Validasi & Aktifkan License'}
                                </Button>
                                <Button variant="outline" onClick={() => router.visit('/login')} className="w-full" size="lg">
                                    Kembali
                                </Button>
                            </form>
                        )}

                        {/* Contact Info */}
                        <div className="rounded-lg border border-blue-200 bg-blue-50 p-4">
                            <h4 className="mb-2 font-semibold text-blue-900">Butuh Bantuan?</h4>
                            <p className="text-sm text-blue-700">Hubungi tim support untuk mendapatkan license key baru atau perpanjangan license.</p>
                            <div className="mt-3 space-y-1 text-sm text-blue-800">
                                <p>
                                    <strong>Email:</strong> support@dolphinhealthtech.co.id
                                </p>
                                <p>
                                    <strong>Website:</strong> https://dolphinhealthtech.co.id
                                </p>
                            </div>
                        </div>

                        {/* Warning */}
                        {/* <div className="rounded-lg border border-yellow-200 bg-yellow-50 p-3">
                            <p className="text-xs text-yellow-800">
                                <strong>Catatan:</strong> Aplikasi tidak dapat digunakan hingga license diperbarui. Hanya
                                administrator yang dapat mengakses halaman ini.
                            </p>
                        </div> */}
                    </CardContent>
                </Card>
            </div>
        </>
    );
}
