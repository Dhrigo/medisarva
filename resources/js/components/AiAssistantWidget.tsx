import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { usePage } from '@inertiajs/react';
import { Bell, Check, Copy, Loader2, Minus, Send, Sparkles } from 'lucide-react';
import React, { useEffect, useState } from 'react';
import ReactMarkdown from 'react-markdown';
import remarkGfm from 'remark-gfm';

// Interface untuk data diagnosa dari form pemeriksaan
interface DiagnosisData {
    umur?: string;
    jenisKelamin?: string;
    keluhan?: Array<{ keluhan: string; durasi: string }>;
    anamnesa?: string;
    tensi?: string;
    suhu?: string;
    nadi?: string;
    rr?: string;
    spo2?: string;
    tinggi?: string;
    berat?: string;
    lingkarPerut?: string;
}

interface AiAssistantWidgetProps {
    diagnosisData?: DiagnosisData;
}

export default function AiAssistantWidget({ diagnosisData }: AiAssistantWidgetProps = {}) {
    // Start minimized by default; user can expand as needed
    const [minimized, setMinimized] = useState(true);
    const [mode, setMode] = useState<'tanya' | 'diagnosa'>('tanya');
    const [text, setText] = useState('');
    const [loading, setLoading] = useState(false);
    const [messages, setMessages] = useState<Array<{ type: 'question' | 'answer'; content: string }>>([]);
    const [hasUnreadAnswer, setHasUnreadAnswer] = useState(false);
    const [isFirstOpen, setIsFirstOpen] = useState(true);
    const [copiedIndex, setCopiedIndex] = useState<number | null>(null);
    const [buttonPosition, setButtonPosition] = useState({ x: 0, y: 0 }); // Will be set in useEffect
    const [isDragging, setIsDragging] = useState(false);
    const [dragStart, setDragStart] = useState({ x: 0, y: 0 });

    // Nama pengguna masuk dari shared props Inertia, fallback 'Dokter'.
    const halaman = usePage().props as unknown as { auth?: { user?: { name?: string } } };
    const namaPengguna = halaman.auth?.user?.name?.trim() ? String(halaman.auth.user.name) : 'Dokter';

    // Auto-minimize on Inertia navigation start so it closes on page changes
    useEffect(() => {
        const onStart = () => setMinimized(true);
        // Inertia fires DOM events on document
        document.addEventListener('inertia:start', onStart);
        return () => document.removeEventListener('inertia:start', onStart);
    }, []);

    // Initialize button position - fixed at bottom right
    useEffect(() => {
        if (typeof window !== 'undefined') {
            setButtonPosition({
                x: window.innerWidth - 96, // Bottom right (80px button + 16px margin)
                y: window.innerHeight - 60, // Fixed at bottom with 60px margin
            });
        }
    }, []);

    // Function to get greeting based on current time
    const getGreeting = () => {
        const hour = new Date().getHours();
        if (hour >= 5 && hour < 12) return 'Selamat Pagi';
        if (hour >= 12 && hour < 15) return 'Selamat Siang';
        if (hour >= 15 && hour < 18) return 'Selamat Sore';
        return 'Selamat Malam';
    };

    const getDoctorName = () => namaPengguna;

    // Function to copy text to clipboard
    const copyToClipboard = async (text: string, index: number) => {
        try {
            await navigator.clipboard.writeText(text);
            setCopiedIndex(index);
            setTimeout(() => setCopiedIndex(null), 2000); // Reset after 2 seconds
        } catch (err) {
            console.error('Failed to copy text: ', err);
        }
    };

    // Drag handlers for button
    const handleMouseDown = (e: React.MouseEvent) => {
        e.preventDefault();
        setIsDragging(true);
        setDragStart({
            x: e.clientX - buttonPosition.x,
            y: e.clientY - buttonPosition.y,
        });
    };

    const handleMouseMove = (e: MouseEvent) => {
        if (!isDragging) return;

        const newX = e.clientX - dragStart.x;
        const newY = e.clientY - dragStart.y;

        // Keep button within viewport bounds
        const maxX = window.innerWidth - 80; // button width ~80px
        const maxY = window.innerHeight - 40; // button height ~40px

        setButtonPosition({
            x: Math.max(16, Math.min(newX, maxX)),
            y: Math.max(16, Math.min(newY, maxY)),
        });
    };

    const handleMouseUp = () => {
        setIsDragging(false);
    };

    // Add mouse event listeners for dragging
    useEffect(() => {
        if (isDragging) {
            document.addEventListener('mousemove', handleMouseMove);
            document.addEventListener('mouseup', handleMouseUp);
            return () => {
                document.removeEventListener('mousemove', handleMouseMove);
                document.removeEventListener('mouseup', handleMouseUp);
            };
        }
    }, [isDragging, dragStart]);

    // Function to build diagnosis prompt template from patient data
    const buildDiagnosisPrompt = (): string => {
        if (!diagnosisData) {
            return 'Data pasien tidak tersedia untuk mode diagnosa.';
        }

        const {
            umur = '-',
            jenisKelamin = '-',
            keluhan = [],
            anamnesa = '',
            tensi = '-',
            suhu = '-',
            nadi = '-',
            rr = '-',
            spo2 = '-',
            tinggi = '-',
            berat = '-',
            lingkarPerut = '-',
        } = diagnosisData;

        // Build keluhan text
        let keluhanText = '';
        if (keluhan && keluhan.length > 0) {
            keluhanText = keluhan.map((k) => `${k.keluhan} selama ${k.durasi}`).join(', ');
        } else {
            keluhanText = '-';
        }

        // Build template
        const template = `Pasien dengan umur ${umur}, jenis kelamin ${jenisKelamin}, mengeluhkan ${keluhanText} dengan tanda vital sebagai berikut:
- Tensi: ${tensi} mmHg
- Suhu: ${suhu}°C
- Nadi: ${nadi} x/menit
- RR: ${rr} x/menit
- SpO2: ${spo2}%
- Tinggi Badan: ${tinggi} cm
- Berat Badan: ${berat} kg
- Lingkar Perut: ${lingkarPerut} cm

${anamnesa ? `Anamnesa: ${anamnesa}` : ''}`;

        return template.trim();
    };

    // Auto-fill text when mode changes to 'diagnosa'
    useEffect(() => {
        if (mode === 'diagnosa') {
            const prompt = buildDiagnosisPrompt();
            setText(prompt);
        } else {
            // Clear text when switching back to 'tanya' mode
            setText('');
        }
    }, [mode]);

    const handleSubmit = async () => {
        if (mode === 'tanya' && text.trim()) {
            const question = text.trim();
            setLoading(true);

            // Add question to messages
            setMessages((prev) => [...prev, { type: 'question', content: question }]);
            setText('');

            try {
                const response = await fetch('/query', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ question }),
                });

                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }

                const data = await response.json();

                // Add answer to messages
                setMessages((prev) => [...prev, { type: 'answer', content: data.result || 'Tidak ada jawaban yang diterima.' }]);

                // Play notification sound and set unread flag if widget is minimized
                if (minimized) {
                    const audio = new Audio(
                        'data:audio/wav;base64,UklGRnoGAABXQVZFZm10IBAAAAABAAEAQB8AAEAfAAABAAgAZGF0YQoGAACBhYqFbF1fdJivrJBhNjVgodDbq2EcBj+a2/LDciUFLIHO8tiJNwgZaLvt559NEAxQp+PwtmMcBjiR1/LMeSwFJHfH8N2QQAoUXrTp66hVFApGn+DyvmwhBDOH0fPTgjMGHm7A7+OZURE',
                    );
                    audio.play().catch((e) => console.log('Audio play failed:', e));
                    setHasUnreadAnswer(true);
                }
            } catch (error) {
                console.error('Error calling AI API:', error);
                setMessages((prev) => [...prev, { type: 'answer', content: 'Maaf, terjadi kesalahan saat menghubungi AI. Silakan coba lagi.' }]);
            } finally {
                setLoading(false);
            }
        } else if (mode === 'diagnosa' && text.trim()) {
            // Handle diagnosis mode - send to AI for diagnosis
            const diagnosisPrompt = text.trim();
            setLoading(true);

            // Add diagnosis prompt to messages
            setMessages((prev) => [...prev, { type: 'question', content: diagnosisPrompt }]);
            setText('');

            try {
                const response = await fetch('/query', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ question: diagnosisPrompt }),
                });

                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }

                const data = await response.json();

                // Add diagnosis result to messages
                setMessages((prev) => [...prev, { type: 'answer', content: data.result || 'Tidak ada hasil diagnosa yang diterima.' }]);

                // Play notification sound and set unread flag if widget is minimized
                if (minimized) {
                    const audio = new Audio(
                        'data:audio/wav;base64,UklGRnoGAABXQVZFZm10IBAAAAABAAEAQB8AAEAfAAABAAgAZGF0YQoGAACBhYqFbF1fdJivrJBhNjVgodDbq2EcBj+a2/LDciUFLIHO8tiJNwgZaLvt559NEAxQp+PwtmMcBjiR1/LMeSwFJHfH8N2QQAoUXrTp66hVFApGn+DyvmwhBDOH0fPTgjMGHm7A7+OZURE',
                    );
                    audio.play().catch((e) => console.log('Audio play failed:', e));
                    setHasUnreadAnswer(true);
                }
            } catch (error) {
                console.error('Error calling AI API:', error);
                setMessages((prev) => [...prev, { type: 'answer', content: 'Maaf, terjadi kesalahan saat melakukan diagnosa. Silakan coba lagi.' }]);
            } finally {
                setLoading(false);
            }
        }
    };

    // Floating minimized button
    if (minimized) {
        return (
            <button
                type="button"
                onClick={(e) => {
                    if (!isDragging) {
                        setMinimized(false);
                        setHasUnreadAnswer(false);
                    }
                }}
                onMouseDown={handleMouseDown}
                className="fixed relative z-[9999] flex cursor-move items-center gap-2 rounded-full bg-blue-600 px-4 py-2 text-white shadow-lg hover:bg-blue-700 focus:outline-none"
                style={{
                    position: 'fixed',
                    zIndex: 9999,
                    left: `${buttonPosition.x}px`,
                    top: `${buttonPosition.y}px`,
                    cursor: isDragging ? 'grabbing' : 'grab',
                }}
                aria-label="Open AI Assistant"
                title="Drag to move, click to open"
            >
                <Sparkles className="h-4 w-4" />
                <span className="text-sm font-medium">AI</span>
                {hasUnreadAnswer && (
                    <div className="absolute -top-1 -right-1 flex items-center justify-center">
                        <Bell className="h-4 w-4 animate-pulse text-yellow-400" />
                        <span className="absolute top-0 right-0 h-2 w-2 rounded-full bg-red-500"></span>
                    </div>
                )}
            </button>
        );
    }

    // Calculate smart positioning for widget
    const getWidgetPosition = () => {
        const maxWidgetWidth = Math.min(448, window.innerWidth - 10); // 28rem or viewport - 32px margin
        const baseWidgetHeight = 700; // base height - increased for larger chat area
        const buttonHeight = 20;
        const margin = 16;

        let left = buttonPosition.x;
        const top = buttonPosition.y + buttonHeight; // 8px gap below button

        // Handle horizontal positioning
        if (left + maxWidgetWidth > window.innerWidth - margin) {
            left = window.innerWidth - maxWidgetWidth - margin;
        }
        if (left < margin) {
            left = margin;
        }

        // Handle vertical positioning with adaptive height
        const spaceBelow = window.innerHeight - (buttonPosition.y + buttonHeight + margin);
        const spaceAbove = buttonPosition.y - margin;
        const minWidgetHeight = 400; // minimum usable height - increased
        const bottomMargin = 5; // Minimal margin - almost touching bottom
        const topMargin = 5; // Minimal margin - almost touching top

        let widgetHeight = baseWidgetHeight;
        let finalTop = top;

        // Always position widget at bottom of screen
        widgetHeight = Math.min(baseWidgetHeight, window.innerHeight - bottomMargin - topMargin);
        finalTop = window.innerHeight - widgetHeight - bottomMargin;

        // Ensure minimum height and final boundary checks with minimal margins
        widgetHeight = Math.max(minWidgetHeight, Math.min(widgetHeight, window.innerHeight - topMargin - bottomMargin));
        finalTop = Math.max(topMargin, Math.min(finalTop, window.innerHeight - widgetHeight - bottomMargin));

        return { left: left, top: finalTop, maxWidth: maxWidgetWidth, height: widgetHeight };
    };

    const widgetPos = getWidgetPosition();

    return (
        <div
            className="fixed z-[9999]"
            style={{
                position: 'fixed',
                zIndex: 9999,
                left: `${widgetPos.left}px`,
                top: `${widgetPos.top}px`,
                width: `${widgetPos.maxWidth}px`,
                height: `${widgetPos.height}px`,
                maxWidth: 'calc(100vw - 2rem)',
            }}
        >
            <Card className="flex h-full flex-col overflow-hidden rounded-lg border border-gray-800 bg-gray-950 shadow-xl">
                {/* Header */}
                <div className="flex flex-shrink-0 items-center justify-between border-b border-gray-800 bg-gray-900 px-3 py-2">
                    <div className="flex items-center gap-2">
                        <Sparkles className="h-4 w-4 text-blue-400" />
                        <span className="text-sm font-semibold text-gray-100">AI Assistant</span>
                    </div>
                    <div className="flex items-center gap-1">
                        <Button
                            variant="ghost"
                            size="icon"
                            className="h-7 w-7 text-gray-400 hover:bg-gray-700 hover:text-gray-100"
                            onClick={() => {
                                setMinimized(true);
                                // Reset button position to bottom right when minimizing
                                setButtonPosition({
                                    x: window.innerWidth - 96,
                                    y: window.innerHeight - 60,
                                });
                            }}
                            title="Minimize"
                        >
                            <Minus className="h-4 w-4" />
                        </Button>
                    </div>
                </div>

                {/* Body */}
                <div className="min-h-0 flex-1 overflow-hidden bg-gray-950">
                    {messages.length === 0 ? (
                        <div className="flex h-full w-full items-center justify-center">
                            <div className="space-y-2 text-center">
                                <Sparkles className="mx-auto h-10 w-10 text-gray-500" />
                                <h3 className="text-base font-semibold text-gray-100">AI Assistant</h3>
                                {isFirstOpen ? (
                                    <div className="space-y-1">
                                        <p className="text-sm font-medium text-blue-400">
                                            {getGreeting()}, {getDoctorName()}!
                                        </p>
                                        <p className="text-sm text-gray-400">Mulai percakapan dengan AI</p>
                                    </div>
                                ) : (
                                    <p className="text-sm text-gray-400">Mulai percakapan dengan AI</p>
                                )}
                            </div>
                        </div>
                    ) : (
                        <div className="h-full space-y-3 overflow-y-auto p-2">
                            {messages.map((message, index) => (
                                <div key={index} className={`flex flex-col ${message.type === 'question' ? 'items-end' : 'items-start'}`}>
                                    <div
                                        className={`max-w-[80%] rounded-lg text-sm ${
                                            message.type === 'question'
                                                ? 'bg-blue-600 px-3 py-2 text-white'
                                                : 'border border-gray-700 bg-gray-900 px-4 py-3 text-gray-100'
                                        }`}
                                    >
                                        {message.type === 'answer' ? (
                                            <div className="prose prose-sm max-w-none prose-invert [&_p]:leading-relaxed [&_strong]:font-bold [&_strong]:text-blue-300 [&>*:first-child]:mt-0 [&>*:last-child]:mb-0">
                                                <ReactMarkdown remarkPlugins={[remarkGfm]}>{message.content}</ReactMarkdown>
                                            </div>
                                        ) : (
                                            <div className="break-words whitespace-pre-wrap">{message.content}</div>
                                        )}
                                    </div>
                                    {message.type === 'answer' && (
                                        <button
                                            onClick={() => copyToClipboard(message.content, index)}
                                            className="mt-1 flex items-center gap-1 rounded p-1 text-xs text-gray-400 opacity-70 transition-opacity duration-200 hover:bg-gray-800 hover:text-gray-200 hover:opacity-100"
                                            title="Copy jawaban"
                                        >
                                            {copiedIndex === index ? (
                                                <>
                                                    <Check className="h-3 w-3 text-green-400" />
                                                    <span className="text-green-400">Copied</span>
                                                </>
                                            ) : (
                                                <>
                                                    <Copy className="h-3 w-3" />
                                                    <span>Copy</span>
                                                </>
                                            )}
                                        </button>
                                    )}
                                </div>
                            ))}
                            {loading && (
                                <div className="flex justify-start">
                                    <div className="rounded-lg border border-gray-700 bg-gray-900 px-3 py-2 text-sm">
                                        <div className="flex items-center gap-2">
                                            <Loader2 className="h-4 w-4 animate-spin text-blue-400" />
                                            <span className="text-gray-100">AI sedang berpikir...</span>
                                        </div>
                                    </div>
                                </div>
                            )}
                        </div>
                    )}
                </div>

                {/* Footer Controls */}
                <div className="flex-shrink-0 border-t border-gray-800 bg-gray-900 px-3 py-2">
                    <div className="flex flex-col gap-2">
                        {/* Top: Wide textarea that grows vertically */}
                        <Textarea
                            value={text}
                            onChange={(e) => setText(e.target.value)}
                            onKeyDown={(e) => {
                                if (mode === 'tanya' && e.key === 'Enter' && !e.shiftKey && !loading) {
                                    e.preventDefault();
                                    handleSubmit();
                                }
                            }}
                            onFocus={() => setIsFirstOpen(false)}
                            disabled={loading}
                            placeholder={
                                loading
                                    ? 'Menunggu jawaban AI...'
                                    : mode === 'tanya'
                                      ? 'Tulis pertanyaan... (Enter untuk kirim, Shift+Enter baris baru)'
                                      : 'Template diagnosa telah diisi otomatis. Anda dapat mengedit sebelum mengirim.'
                            }
                            rows={3}
                            className="max-h-16 w-full resize-none overflow-x-hidden overflow-y-auto border-gray-700 bg-gray-800 text-sm text-gray-100 placeholder:text-gray-400 focus:border-blue-400"
                        />

                        {/* Bottom: Select on left, Enter button on right */}
                        <div className="flex items-center gap-2">
                            <Select value={mode} onValueChange={(v) => setMode(v as 'tanya' | 'diagnosa')}>
                                <SelectTrigger className="h-8 w-[110px]">
                                    <SelectValue placeholder="Pilih" />
                                </SelectTrigger>
                                <SelectContent className="z-[10000]">
                                    <SelectItem value="tanya">Tanya</SelectItem>
                                    <SelectItem value="diagnosa">Diagnosa</SelectItem>
                                </SelectContent>
                            </Select>

                            <div className="flex-1" />

                            <Button size="sm" onClick={handleSubmit} disabled={loading || !text.trim()} className="h-8" aria-label="Kirim">
                                {loading ? <Loader2 className="h-4 w-4 animate-spin" /> : <Send className="h-4 w-4" />}
                            </Button>
                        </div>
                    </div>
                </div>
            </Card>
        </div>
    );
}
