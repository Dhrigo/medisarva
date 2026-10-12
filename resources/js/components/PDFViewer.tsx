import { useState, useRef, useEffect } from 'react';
import { PDFDocument } from 'pdf-lib';
import { Button } from '@/components/ui/button';
import { ChevronLeft, ChevronRight, ZoomIn, ZoomOut } from 'lucide-react';

interface PDFViewerProps {
    fileUrl: string;
    className?: string;
}

export default function PDFViewer({ fileUrl, className = '' }: PDFViewerProps) {
    const [numPages, setNumPages] = useState<number>(0);
    const [pageNumber, setPageNumber] = useState<number>(1);
    const [scale, setScale] = useState<number>(1.0);
    const [loading, setLoading] = useState<boolean>(true);
    const [error, setError] = useState<string | null>(null);
    const [pdfDoc, setPdfDoc] = useState<PDFDocument | null>(null);
    const [pageUrl, setPageUrl] = useState<string | null>(null);
    const [containerWidth, setContainerWidth] = useState<number>(0);
    const containerRef = useRef<HTMLDivElement>(null);

    // Update container width on resize
    useEffect(() => {
        const updateWidth = () => {
            if (containerRef.current) {
                const width = containerRef.current.offsetWidth - 32;
                setContainerWidth(width);
            }
        };

        updateWidth();
        window.addEventListener('resize', updateWidth);
        return () => window.removeEventListener('resize', updateWidth);
    }, []);

    // Load PDF document
    useEffect(() => {
        const loadPdf = async () => {
            try {
                setLoading(true);
                setError(null);

                const response = await fetch(fileUrl);
                if (!response.ok) {
                    throw new Error('Failed to fetch PDF');
                }

                const arrayBuffer = await response.arrayBuffer();
                const pdf = await PDFDocument.load(arrayBuffer);

                setPdfDoc(pdf);
                setNumPages(pdf.getPageCount());
                setLoading(false);
            } catch (err) {
                console.error('Error loading PDF:', err);
                setError('Gagal memuat dokumen PDF');
                setLoading(false);
            }
        };

        if (fileUrl) {
            loadPdf();
        }

        // Cleanup on unmount
        return () => {
            if (pageUrl) {
                URL.revokeObjectURL(pageUrl);
            }
        };
    }, [fileUrl]);

    // Render current page
    useEffect(() => {
        const renderPage = async () => {
            if (!pdfDoc || pageNumber < 1 || pageNumber > numPages) {
                return;
            }

            try {
                // Clean up previous page URL
                if (pageUrl) {
                    URL.revokeObjectURL(pageUrl);
                }

                // Create a new PDF with just the current page
                const newPdf = await PDFDocument.create();
                const [copiedPage] = await newPdf.copyPages(pdfDoc, [pageNumber - 1]);
                newPdf.addPage(copiedPage);

                // Save and create blob URL
                const pdfBytes = await newPdf.save();
                const blob = new Blob([new Uint8Array(pdfBytes)], { type: 'application/pdf' });
                const url = URL.createObjectURL(blob);

                setPageUrl(url);
            } catch (err) {
                console.error('Error rendering page:', err);
                setError('Gagal merender halaman PDF');
            }
        };

        renderPage();
    }, [pdfDoc, pageNumber, numPages]);

    const goToPrevPage = () => {
        setPageNumber((prev) => Math.max(prev - 1, 1));
    };

    const goToNextPage = () => {
        setPageNumber((prev) => Math.min(prev + 1, numPages));
    };

    const zoomIn = () => {
        setScale((prev) => Math.min(prev + 0.2, 2.0));
    };

    const zoomOut = () => {
        setScale((prev) => Math.max(prev - 0.2, 0.5));
    };

    // Calculate iframe dimensions based on scale
    const baseWidth = containerWidth || 595;
    const iframeWidth = baseWidth * scale;
    const iframeHeight = (iframeWidth / 595) * 842; // A4 aspect ratio

    return (
        <div className="col-span-3 flex flex-col border rounded-lg overflow-hidden">
            {/* PDF Display */}
            <div
                ref={containerRef}
                className="flex-1 overflow-auto bg-gray-100 dark:bg-gray-950 p-4"
            >
                <div className="flex justify-center items-start min-h-full">
                    {loading && (
                        <div className="flex items-center justify-center h-96">
                            <div className="text-center">
                                <div className="animate-spin rounded-full h-12 w-12 border-b-2 border-primary mx-auto mb-4"></div>
                                <p className="text-sm text-muted-foreground">
                                    Memuat dokumen...
                                </p>
                            </div>
                        </div>
                    )}

                    {error && (
                        <div className="flex items-center justify-center h-96">
                            <div className="text-center">
                                <p className="text-red-500 font-medium mb-2">
                                    {error}
                                </p>
                                <p className="text-sm text-muted-foreground">
                                    Pastikan file PDF valid dan dapat diakses
                                </p>
                            </div>
                        </div>
                    )}

                    {!loading && !error && pageUrl && (
                        <iframe
                            src={pageUrl}
                            className="shadow-lg bg-white border-0"
                            style={{
                                width: `${iframeWidth}px`,
                                height: `${iframeHeight}px`,
                                maxWidth: '100%',
                            }}
                            title={`PDF Page ${pageNumber}`}
                        />
                    )}
                </div>
            </div>
        </div>
    );
}