import { useRef, useEffect } from 'react';
import SignatureCanvas from 'react-signature-canvas';
import { Button } from '@/components/ui/button';
import { Eraser, Download } from 'lucide-react';

interface SignaturePadProps {
    onSave: (dataUrl: string) => void;
    className?: string;
    hideHeader?: boolean;
}

export default function SignaturePad({ onSave, className = '', hideHeader = false }: SignaturePadProps) {
    const sigCanvas = useRef<SignatureCanvas>(null);

    const clear = () => {
        sigCanvas.current?.clear();
    };

    const save = () => {
        if (sigCanvas.current?.isEmpty()) {
            alert('Silakan tanda tangan terlebih dahulu');
            return;
        }
        const dataUrl = sigCanvas.current?.toDataURL('image/png');
        if (dataUrl) {
            onSave(dataUrl);
        }
    };

    return (
        <div className={`col-span-2 flex flex-col`}>
            <div className="border-2 border-dashed border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-black p-4 flex flex-col">
                {!hideHeader && (
                    <div className="mb-3">
                        <h3 className="font-semibold text-lg">Area Tanda Tangan</h3>
                        <p className="text-sm text-muted-foreground">
                            Tanda tangan di area putih di bawah ini
                        </p>
                    </div>
                )}

                {/* Canvas Container */}
                <div className="flex-1 border border-gray-300 dark:border-gray-600 rounded-md bg-white relative overflow-hidden max-h-[500px]">
                    <SignatureCanvas
                        ref={sigCanvas}
                        canvasProps={{
                            className: 'w-full h-full',
                            style: { touchAction: 'none', height: 150 }
                        }}
                        backgroundColor="white"
                        penColor="black"
                        minWidth={1}
                        maxWidth={2.5}
                    />
                    {/* Signature Line */}
                    <div className="absolute bottom-8 left-8 right-8 border-b-2 border-gray-400 pointer-events-none"></div>
                    <div className="absolute bottom-2 left-1/2 -translate-x-1/2 text-xs text-gray-500 pointer-events-none">
                        ( Tanda Tangan Pasien/Penanggung Jawab )
                    </div>
                </div>

                {/* Controls */}
                <div className="flex gap-2 mt-4">
                    <Button
                        type="button"
                        variant="outline"
                        onClick={clear}
                        className="flex-1"
                    >
                        <Eraser className="mr-2 h-4 w-4" />
                        Hapus
                    </Button>
                    <Button
                        type="button"
                        onClick={save}
                        className="flex-1 bg-cyan-500 hover:bg-cyan-600"
                    >
                        <Download className="mr-2 h-4 w-4" />
                        Simpan
                    </Button>
                </div>

                <div className="mt-3 text-xs text-muted-foreground text-center">
                    <p>Gunakan mouse atau sentuh layar untuk menandatangani</p>
                </div>
            </div>
        </div>
    );
}
