import React, { useState, useEffect, useRef } from 'react';
import { Head, router } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';
import { Maximize, Minimize } from 'lucide-react';
import { Button } from '@/components/ui/button';

interface MonitorProps {
    settings?: {
        nama: string;
        alamat?: string;
        video_id?: string;
    };
    category_label?: string;
    loket_filter?: string;
    initialQueueData?: any;
}

function Monitor({ settings, loket_filter, category_label, initialQueueData }: MonitorProps) {
    const [currentTime, setCurrentTime] = useState('');
    const [isFullscreen, setIsFullscreen] = useState(false);

    // Queue Data State
    const [queueData, setQueueData] = useState<any>(initialQueueData);

    // Notification Queue State
    const [notificationQueue, setNotificationQueue] = useState<any[]>([]);
    const [currentAnnouncement, setCurrentAnnouncement] = useState<any | null>(null);
    const [isPlaying, setIsPlaying] = useState(false);
    const [audioEnabled, setAudioEnabled] = useState(false);

    // Status Indicator (Green = Active/Polling)
    const [isPolling, setIsPolling] = useState(true);

    // Ref to track last processed announcement to avoid duplicates
    const lastProcessedAntrianRef = useRef<string | null>(null);

    // Default Video: Coral Reef 4K (Neutral, Calming)
    const videoId = 'zWH_9VRWn8Y';

    // 1. Clock Logic
    useEffect(() => {
        const updateTime = () => {
            const now = new Date();
            setCurrentTime(now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' }));
        };
        updateTime();
        const interval = setInterval(updateTime, 1000);
        return () => clearInterval(interval);
    }, []);

    // 2. Polling Logic (The Core)
    useEffect(() => {
        const fetchQueueData = async () => {
            try {
                const urlObj = new URL('/api/antrian/data', window.location.origin);
                if (loket_filter) {
                    urlObj.searchParams.append('loket', loket_filter);
                }

                const response = await fetch(urlObj.toString());
                if (!response.ok) throw new Error('Network response was not ok');

                const result = await response.json();

                if (result.success) {
                    setQueueData((prev: any) => {
                        // Simple check to avoid unnecessary re-renders if data hash is same?
                        // For now we just set it, React handles basic equality checks.
                        return result;
                    });
                    setIsPolling(true);
                }
            } catch (error) {
                console.error("Polling failed:", error);
                setIsPolling(false);
            }
        };

        // Initial fetch
        fetchQueueData();

        // Poll every 3 seconds
        const intervalId = setInterval(fetchQueueData, 3000);

        return () => clearInterval(intervalId);
    }, [loket_filter]);

    // 3. Announcement Trigger Logic
    useEffect(() => {
        if (queueData?.force_announce_data) {
            const announceData = queueData.force_announce_data;
            const antrianNumber = announceData.antrian;

            // Only trigger if this is a NEW announcement we haven't processed yet
            if (antrianNumber !== lastProcessedAntrianRef.current) {
                console.log("Triggering Announcement for:", antrianNumber);

                // Add to queue
                setNotificationQueue(prev => [...prev, announceData]);

                // Update ref immediately to prevent double-add
                lastProcessedAntrianRef.current = antrianNumber;
            }
        }
    }, [queueData]);

    // 4. Audio Processing Logic
    useEffect(() => {
        if (!isPlaying && notificationQueue.length > 0) {
            playNextNotification();
        }
    }, [notificationQueue, isPlaying]);

    const playNextNotification = () => {
        if (notificationQueue.length === 0) return;

        setIsPlaying(true);
        const nextAnnouncement = notificationQueue[0];
        setCurrentAnnouncement(nextAnnouncement); // Show in Big Box

        // Remove from queue
        setNotificationQueue(prev => prev.slice(1));

        // Generate and Play Audio
        const speechText = `Nomor Antrian, ${nextAnnouncement.antrian}, Silakan menuju ${nextAnnouncement.tujuan}.`;

        const finishAnnouncement = () => {
            // Delay closing the modal to let user see it for a bit after speech
            setTimeout(() => {
                setIsPlaying(false);
                setTimeout(() => setCurrentAnnouncement(null), 5000); // 5 seconds display after speech
            }, 1000); // 1 second buffer after speech end
        };

        // Use browser built-in TTS
        if ('speechSynthesis' in window) {
            // Cancel any ongoing speech first
            window.speechSynthesis.cancel();

            const speak = () => {
                const utterance = new SpeechSynthesisUtterance(speechText);

                // Try to get Indonesian voice, fallback to default
                const voices = window.speechSynthesis.getVoices();
                const indonesianVoice = voices.find(voice => voice.lang.startsWith('id'));

                if (indonesianVoice) {
                    utterance.voice = indonesianVoice;
                    utterance.lang = 'id-ID';
                } else {
                    // Fallback to default voice
                    utterance.lang = 'id-ID';
                    console.warn('Indonesian voice not found, using default');
                }

                utterance.rate = 0.9; // Slightly slower for clarity
                utterance.pitch = 1.0;
                utterance.volume = 1.0;

                utterance.onend = () => {
                    finishAnnouncement();
                };

                utterance.onerror = (e) => {
                    console.error("Speech error", e);
                    // Even on error, we must finish so it doesn't get stuck
                    finishAnnouncement();
                };

                console.log('Speaking:', speechText);
                window.speechSynthesis.speak(utterance);
            };

            // Ensure voices are loaded before speaking
            if (window.speechSynthesis.getVoices().length > 0) {
                speak();
            } else {
                // Wait for voices to load
                window.speechSynthesis.onvoiceschanged = () => {
                    speak();
                };
                // Fallback timeout in case onvoiceschanged never fires
                setTimeout(speak, 100);
            }
        } else {
            console.error("Browser does not support TTS");
            // No TTS, just show it for a fixed time then close
            setTimeout(() => {
                finishAnnouncement();
            }, 3000); // Simulate 3s speech duration
        }
    };

    // Enable Audio (User must interact first to bypass autoplay policy)
    const enableAudio = () => {
        if ('speechSynthesis' in window) {
            // Trigger a silent speech to initialize and request permission
            const utterance = new SpeechSynthesisUtterance('');
            window.speechSynthesis.speak(utterance);
            setAudioEnabled(true);
            console.log('Audio enabled');
        }
    };

    // Fullscreen Toggle
    const toggleFullscreen = () => {
        if (!document.fullscreenElement) {
            document.documentElement.requestFullscreen();
            setIsFullscreen(true);
        } else {
            if (document.exitFullscreen) {
                document.exitFullscreen();
                setIsFullscreen(false);
            }
        }
    };

    // Helper to get color for loket type
    const getLoketColor = (kategori: string) => {
        const normalized = kategori?.toLowerCase();
        // Explicit class names for Tailwind scanner
        if (normalized === 'pendaftaran') return 'bg-blue-600';
        if (normalized === 'perawat') return 'bg-green-600';
        if (normalized === 'dokter') return 'bg-teal-600';
        return 'bg-gray-600';
    };

    const data = queueData?.data || [];
    const activeVideoId = settings?.video_id || videoId;

    return (
        <div className="h-screen bg-gray-100 flex flex-col font-sans overflow-hidden" style={{ zoom: 0.9 }}>
            <Head title={`Monitor Antrian ${category_label ? '- ' + category_label : ''}`} />

            {/* Header */}
            <header className="bg-white shadow-md px-6 py-4 flex justify-between items-center z-10">
                <div className="flex items-center gap-4">
                    {/* Status Indicator */}
                    <div
                        className={`w-3 h-3 rounded-full ${isPolling ? 'bg-green-500 animate-pulse' : 'bg-red-500'}`}
                        title={isPolling ? "System Active" : "Connection Issue"}
                    />

                    {/* Logo/Name */}
                    <div>
                        <h1 className="text-2xl font-bold text-gray-800 uppercase tracking-wider">
                            {settings?.nama || 'KLINIK SEHAT'}
                        </h1>
                        <p className="text-sm text-gray-500 uppercase tracking-widest">
                            {category_label || 'Sistem Antrian Terpadu'}
                        </p>
                    </div>
                </div>

                <div className="flex items-center gap-6">
                    <div className="text-right">
                        <div className="text-3xl font-mono font-bold text-gray-800 leading-none">
                            {currentTime}
                        </div>
                        <div className="text-xs text-gray-500 mt-1 uppercase font-semibold">
                            {new Date().toLocaleDateString('id-ID', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' })}
                        </div>
                    </div>
                    {!audioEnabled && (
                        <Button
                            variant="outline"
                            size="sm"
                            onClick={enableAudio}
                            className="text-orange-600 border-orange-600 hover:bg-orange-50"
                        >
                            🔊 Aktifkan Suara
                        </Button>
                    )}
                    <Button variant="ghost" size="icon" onClick={toggleFullscreen} className="text-gray-400 hover:text-gray-600">
                        {isFullscreen ? <Minimize /> : <Maximize />}
                    </Button>
                </div>
            </header>

            {/* Main Content */}
            <main className="flex-1 flex p-4 gap-4 overflow-hidden relative">

                {/* Left Side: Video / Big Announcement Box */}
                <div className="flex-1 flex flex-col gap-4 relative">
                    {/* Video Player Background/Foreground */}
                    <div className="flex-1 bg-black rounded-xl overflow-hidden relative shadow-lg">
                        <iframe
                            className="w-full h-full absolute inset-0 object-cover"
                            src={`https://www.youtube.com/embed/${activeVideoId}?autoplay=1&mute=1&controls=0&loop=1&playlist=${activeVideoId}&showinfo=0&rel=0&iv_load_policy=3&modestbranding=1`}
                            style={{ pointerEvents: 'none' }}
                            title="Monitor Background"
                            allow="autoplay; encrypted-media"
                        />

                        {/* Overlay Gradient */}
                        <div className="absolute inset-0 bg-gradient-to-t from-black/60 to-transparent pointer-events-none"></div>
                    </div>

                    {/* CALLING OVERLAY (The 'Big Box') */}
                    {currentAnnouncement && (
                        <div className="absolute inset-0 z-50 flex items-center justify-center p-10 animate-in fade-in zoom-in duration-300">
                            <div className="bg-white/95 backdrop-blur-xl border-4 border-blue-500 rounded-3xl shadow-2xl p-12 text-center w-full max-w-4xl transform scale-110">
                                <h2 className="text-4xl font-bold text-gray-500 mb-4 tracking-widest uppercase">Panggilan Antrian</h2>
                                <div className="text-[10rem] font-black text-blue-600 leading-none mb-6 font-mono drop-shadow-sm">
                                    {currentAnnouncement.antrian}
                                </div>
                                <div className="space-y-2">
                                    <p className="text-3xl text-gray-800 font-bold">
                                        {currentAnnouncement.nama_pasien}
                                    </p>
                                    <div className="h-1 w-32 bg-gray-200 mx-auto my-4 rounded-full"></div>
                                    <p className="text-2xl text-gray-600 font-medium">
                                        Silakan menuju: <span className="text-blue-600 font-bold">{currentAnnouncement.tujuan}</span>
                                    </p>
                                </div>
                            </div>
                        </div>
                    )}

                    {/* Running Text / Footer Info */}
                    <div className="bg-white rounded-xl p-4 shadow-sm overflow-hidden whitespace-nowrap">
                        <div className="inline-block animate-[marquee_20s_linear_infinite] text-lg font-medium text-gray-700">
                            Selamat Datang di {settings?.nama}. Budayakan antri dan tetap patuhi protokol kesehatan. Terima kasih atas kunjungan Anda.
                        </div>
                    </div>
                </div>

                {/* Right Side: Queue List */}
                <div className="w-[450px] flex flex-col gap-4 h-full overflow-hidden">
                    {data.map((loket: any, index: number) => {
                        // Dynamic Styling based on total items
                        const totalItems = data.length;
                        let numberSize = 'text-6xl';

                        if (totalItems === 1) numberSize = 'text-[12rem] leading-none';
                        else if (totalItems === 2) numberSize = 'text-9xl';
                        else if (totalItems === 3) numberSize = 'text-8xl';

                        return (
                            <div
                                key={loket.loket_id || index}
                                className={`bg-white rounded-xl shadow-md overflow-hidden flex flex-col transition-all duration-500 hover:shadow-lg border border-gray-100 ${totalItems <= 3 ? 'flex-1' : 'flex-1 min-h-0'}`}
                            >
                                {/* Loket Header */}
                                <div className={`${getLoketColor(loket.loket_kategori)} p-4 text-white flex justify-between items-center`}>
                                    <div>
                                        <h3 className="text-2xl font-bold">{loket.loket_nama}</h3>
                                        <p className="text-xs opacity-90 font-medium uppercase tracking-wider">{loket.poli_nama}</p>
                                    </div>
                                    {/* <div className="text-right">
                                        <span className="text-xs opacity-75 block">Total</span>
                                        <span className="font-bold text-xl">{loket.total_hari_ini}</span>
                                    </div> */}
                                </div>

                                {/* Loket Body */}
                                <div className="p-6 text-center flex-1 flex flex-col justify-center items-center bg-gray-50/50">
                                    {loket.sedang_dilayani ? (
                                        <>
                                            <p className="text-sm font-semibold text-gray-400 uppercase tracking-widest mb-2">Sedang Dilayani</p>
                                            <div className={`${numberSize} font-black text-gray-800 font-mono tracking-tighter mb-2 transition-all duration-300`}>
                                                {loket.sedang_dilayani.antrian}
                                            </div>
                                            {/* <p className="text-base text-gray-600 font-medium truncate w-full px-4">
                                                {loket.sedang_dilayani.nama_pasien}
                                            </p> */}
                                        </>
                                    ) : (
                                        <div className="flex flex-col items-center justify-center h-full py-4 opacity-50">
                                            <div className={`font-bold text-gray-300 mb-2 ${totalItems === 1 ? 'text-9xl' : 'text-6xl'}`}>--</div>
                                            <p className="text-sm text-gray-400 font-medium">Menunggu Pelayanan</p>
                                        </div>
                                    )}
                                </div>
                            </div>
                        );
                    })}
                </div>

            </main>
        </div>
    );
}


export default function BungkusMonitor(props: Record<string, unknown>): React.JSX.Element {
    const isi = Monitor(props as never);
    return (
            <AppLayout>
                <div className="flex h-full min-0 flex-1 flex-col gap-4 p-4">
                    {isi}
                </div>
            </AppLayout>
        );
}