import SignaturePad from '@/components/SignaturePad';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { csrfToken } from '@/utils/csrf';
import { generateConsentPdfWithSignature } from '@/utils/pdfGenConst';
import axios from 'axios';
import { Loader2, RotateCcw, Send } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';

interface ModalTandaTanganProps {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    pasienId: number;
    pasienNama: string;
    pdfUrl: string;
}

export default function ModalTandaTangan({ open, onOpenChange, pasienId, pasienNama, pdfUrl }: ModalTandaTanganProps) {
    const [isSubmitting, setIsSubmitting] = useState(false);
    const [previewOpen, setPreviewOpen] = useState(false);
    const [signedPdfUrl, setSignedPdfUrl] = useState<string | null>(null);
    const [downloadFilename, setDownloadFilename] = useState<string>('');
    const [previewPdfUrl, setPreviewPdfUrl] = useState<string | null>(null);
    const [isLoadingPreview, setIsLoadingPreview] = useState(false);

    // Generate preview PDF when modal opens
    const generatePreviewPdf = async () => {
        if (!open || previewPdfUrl) return; // Don't regenerate if already exists

        setIsLoadingPreview(true);
        try {
            // Get patient data from backend
            const response = await fetch('/api/pasien/get-patient-data-pdf', {
                method: 'POST',
                headers: {
                    'X-XSRF-TOKEN': csrfToken(),
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                },
                body: JSON.stringify({
                    pasien_id: pasienId,
                }),
            });

            if (!response.ok) {
                throw new Error('Failed to fetch patient data');
            }

            const responseData = await response.json();

            if (responseData?.success) {
                const { pasien, klinik } = responseData.data;

                // Generate preview PDF without signature
                const pdfBlob = await generateConsentPdfWithSignature(
                    pasien,
                    klinik,
                    '', // Empty signature for preview
                );

                // Create object URL for preview
                const url = URL.createObjectURL(pdfBlob);
                setPreviewPdfUrl(url);
            }
        } catch (error) {
            console.error('Error generating preview PDF:', error);
            toast.error('Gagal membuat preview PDF');
        } finally {
            setIsLoadingPreview(false);
        }
    };

    // Generate preview when modal opens
    if (open && !previewPdfUrl && !isLoadingPreview) {
        generatePreviewPdf();
    }

    // Cleanup preview URL when modal closes
    if (!open && previewPdfUrl) {
        URL.revokeObjectURL(previewPdfUrl);
        setPreviewPdfUrl(null);
    }

    const handleSaveSignature = async (signatureDataUrl: string) => {
        if (!signatureDataUrl) {
            toast.error('Tanda tangan tidak valid');
            return;
        }

        setIsSubmitting(true);

        try {
            // Get patient data from backend using API route (no CSRF token needed)
            const response = await fetch('/api/pasien/get-patient-data-pdf', {
                method: 'POST',
                headers: {
                    'X-XSRF-TOKEN': csrfToken(),
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                },
                body: JSON.stringify({
                    pasien_id: pasienId,
                }),
            });

            if (!response.ok) {
                throw new Error('Failed to fetch patient data');
            }

            const responseData = await response.json();

            if (responseData?.success) {
                const { pasien, klinik } = responseData.data;

                // Generate PDF in frontend using pdf-lib
                const pdfBlob = await generateConsentPdfWithSignature(pasien, klinik, signatureDataUrl);

                // Create object URL for preview
                const pdfUrl = URL.createObjectURL(pdfBlob);
                const filename = `general_consent_${new Date().toISOString().split('T')[0]}_${pasienNama}.pdf`;

                setSignedPdfUrl(pdfUrl);
                setDownloadFilename(filename);

                // Close signature modal and open preview modal
                onOpenChange(false);
                setPreviewOpen(true);

                toast.success('PDF berhasil dibuat! Silakan review sebelum mengirim.');
            } else {
                toast.error('Gagal mendapatkan data pasien');
            }
        } catch (error) {
            console.error('Error fetching patient data:', error);
            toast.error('Gagal mendapatkan data pasien');
        } finally {
            setIsSubmitting(false);
        }
    };

    const handleSendPdf = async () => {
        if (signedPdfUrl) {
            try {
                // Convert blob URL to base64 for server upload
                const response = await fetch(signedPdfUrl);
                const blob = await response.blob();
                const reader = new FileReader();

                reader.onloadend = async () => {
                    const base64data = reader.result as string;

                    // Save PDF to server. Pakai axios (bukan fetch) supaya header X-XSRF-TOKEN
                    // ikut terkirim dari konfigurasi global di app.tsx; endpoint ini
                    // berada di group `api` yang sekarang dilindungi CSRF.
                    try {
                        await axios.post('/api/pasien/save-pdf-to-server', {
                            pasien_id: pasienId,
                            pdf_file: base64data,
                            filename: downloadFilename,
                        });
                    } catch (error) {
                        console.error('Error saving PDF to server:', error);
                        // Continue with download even if server save fails
                    }

                    // Trigger download
                    const link = document.createElement('a');
                    link.href = signedPdfUrl;
                    link.download = downloadFilename;
                    document.body.appendChild(link);
                    link.click();
                    document.body.removeChild(link);

                    toast.success('PDF berhasil diunduh dan disimpan!');

                    // Update gen_const to mark signature as completed using API route
                    try {
                        await fetch('/api/pasien/update-gen-const', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                Accept: 'application/json',
                                'X-XSRF-TOKEN': csrfToken(),
                            },
                            body: JSON.stringify({
                                pasien_id: pasienId,
                            }),
                        });
                    } catch (error) {
                        console.error('Error updating gen_const:', error);
                    }

                    setPreviewOpen(false);

                    // Clean up object URL and reset state
                    setTimeout(() => {
                        if (signedPdfUrl) {
                            URL.revokeObjectURL(signedPdfUrl);
                        }
                        setSignedPdfUrl(null);
                        setDownloadFilename('');

                        // Reload page to update button visibility
                        window.location.reload();
                    }, 300);
                };

                reader.readAsDataURL(blob);
            } catch (error) {
                console.error('Error processing PDF:', error);
                toast.error('Gagal memproses PDF');
            }
        }
    };

    const handleRetry = () => {
        // Clean up object URL
        if (signedPdfUrl) {
            URL.revokeObjectURL(signedPdfUrl);
        }
        setSignedPdfUrl(null);
        setDownloadFilename('');

        // Close preview and reopen signature modal
        setPreviewOpen(false);
        onOpenChange(true);

        toast.info('Silakan tanda tangan ulang');
    };

    const handleSignatureModalClose = (open: boolean) => {
        if (!open && isSubmitting) {
            // Prevent closing while submitting
            return;
        }
        onOpenChange(open);
    };

    const handlePreviewModalClose = (open: boolean) => {
        if (!open) {
            // Clean up object URL and reset state
            if (signedPdfUrl) {
                URL.revokeObjectURL(signedPdfUrl);
            }
            setSignedPdfUrl(null);
            setDownloadFilename('');
        }
        setPreviewOpen(open);
    };

    return (
        <>
            {/* Signature Modal */}
            <Dialog open={open} onOpenChange={handleSignatureModalClose}>
                <DialogContent
                    className="max-h-[85vh] overflow-y-auto rounded-lg"
                    style={{ width: '90vw', maxWidth: '80rem' } as any}
                    aria-describedby={undefined}
                >
                    <DialogHeader>
                        <DialogTitle>Tanda Tangan Surat Persetujuan Umum - {pasienNama}</DialogTitle>
                    </DialogHeader>

                    {isSubmitting && (
                        <div className="absolute inset-0 z-50 flex items-center justify-center rounded-lg bg-black/50">
                            <div className="flex flex-col items-center gap-3 rounded-lg bg-white p-6 shadow-xl dark:bg-gray-800">
                                <Loader2 className="h-8 w-8 animate-spin text-cyan-500" />
                                <p className="text-sm font-medium">Membuat PDF...</p>
                            </div>
                        </div>
                    )}

                    <div className="grid min-h-[60vh] grid-cols-5 gap-6">
                        {/* Left: PDF Preview - 60% width */}
                        <div className="col-span-3 overflow-hidden rounded-lg border bg-gray-50 dark:bg-gray-900">
                            {isLoadingPreview ? (
                                <div className="flex h-full items-center justify-center">
                                    <div className="flex flex-col items-center gap-3">
                                        <Loader2 className="h-8 w-8 animate-spin text-cyan-500" />
                                        <p className="text-sm text-gray-600 dark:text-gray-400">Memuat preview PDF...</p>
                                    </div>
                                </div>
                            ) : previewPdfUrl ? (
                                <iframe src={previewPdfUrl} className="h-full w-full border-0" style={{ minHeight: '60vh' }} title="PDF Preview" />
                            ) : (
                                <div className="flex h-full items-center justify-center">
                                    <p className="text-sm text-gray-600 dark:text-gray-400">Preview tidak tersedia</p>
                                </div>
                            )}
                        </div>

                        {/* Right: Signature Pad - 40% width */}
                        <SignaturePad onSave={handleSaveSignature} />
                    </div>
                </DialogContent>
            </Dialog>

            {/* Preview Modal */}
            <Dialog open={previewOpen} onOpenChange={handlePreviewModalClose}>
                <DialogContent
                    className="overflow-hidden rounded-lg p-0 p-4"
                    style={{ width: 'fit-content', maxWidth: '90vw', maxHeight: '95vh' } as any}
                    aria-describedby={undefined}
                >
                    <DialogHeader>
                        <DialogTitle>Preview PDF Bertanda Tangan - {pasienNama}</DialogTitle>
                    </DialogHeader>

                    <div className="flex flex-col">
                        {/* PDF Preview */}
                        <div className="overflow-hidden dark:bg-black">
                            {signedPdfUrl && (
                                <iframe
                                    src={signedPdfUrl}
                                    className="w-full border-0"
                                    style={{
                                        width: '100%',
                                        height: '842px',
                                        maxHeight: 'calc(95vh - 120px)',
                                    }}
                                    title="PDF Preview"
                                />
                            )}
                        </div>

                        {/* Action Buttons */}
                        <div className="flex justify-end gap-3 border-t border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-black">
                            <Button type="button" variant="outline" onClick={handleRetry} className="flex items-center gap-2">
                                <RotateCcw className="h-4 w-4" />
                                Ulangi Tanda Tangan
                            </Button>
                            <Button type="button" onClick={handleSendPdf} className="flex items-center gap-2 bg-cyan-500 hover:bg-cyan-600">
                                <Send className="h-4 w-4" />
                                Kirim & Unduh PDF
                            </Button>
                        </div>
                    </div>
                </DialogContent>
            </Dialog>
        </>
    );
}
