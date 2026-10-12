import { Head } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { usePage } from '@inertiajs/react';
import { Home, ArrowLeft, Search, Sparkles } from 'lucide-react';

interface NotFoundPageProps {
  title?: string;
  message?: string;
}

interface PageProps {
  title?: string;
  message?: string;
  [key: string]: any;
}

export default function NotFoundPage({ title, message }: NotFoundPageProps) {
  const { props } = usePage<PageProps>();
  const pageTitle = title || props?.title || 'Halaman Tidak Ditemukan';
  const pageMessage = message || props?.message || 'Maaf, halaman yang Anda cari tidak dapat ditemukan.';

  const handleGoBack = () => {
    window.history.back();
  };

  const handleGoHome = () => {
    window.location.href = '/';
  };

  return (
    <>
      <Head title={pageTitle} />
      <div className="relative flex min-h-screen items-center justify-center overflow-hidden px-4 py-12 sm:px-6 lg:px-8">
        {/* Animated Gradient Background */}
        <div className="absolute inset-0 bg-gradient-to-br from-blue-50 via-purple-50 to-pink-50 dark:from-gray-900 dark:via-purple-900 dark:to-blue-900">
          <div className="absolute inset-0 bg-[url('data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNjAiIGhlaWdodD0iNjAiIHZpZXdCb3g9IjAgMCA2MCA2MCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48ZyBmaWxsPSJub25lIiBmaWxsLXJ1bGU9ImV2ZW5vZGQiPjxnIGZpbGw9IiM5Q0EzQUYiIGZpbGwtb3BhY2l0eT0iMC4wNSI+PHBhdGggZD0iTTM2IDE0YzAtMi4yMSAxLjc5LTQgNC00czQgMS43OSA0IDQtMS43OSA0LTQgNC00LTEuNzktNC00em0wIDQwYzAtMi4yMSAxLjc5LTQgNC00czQgMS43OSA0IDQtMS43OSA0LTQgNC00LTEuNzktNC00ek0xNCAzNmMtMi4yMSAwLTQtMS43OS00LTRzMS43OS00IDQtNCA0IDEuNzkgNCA0LTEuNzkgNC00IDR6bTQwIDBjLTIuMjEgMC00LTEuNzktNC00czEuNzktNCA0LTQgNCAxLjc5IDQgNC0xLjc5IDQtNCA0eiIvPjwvZz48L2c+PC9zdmc+')] opacity-40"></div>
        </div>

        {/* Floating Orbs */}
        <div className="absolute top-20 left-10 h-72 w-72 animate-pulse rounded-full bg-gradient-to-r from-blue-400 to-purple-400 opacity-20 blur-3xl"></div>
        <div className="absolute bottom-20 right-10 h-96 w-96 animate-pulse rounded-full bg-gradient-to-r from-pink-400 to-orange-400 opacity-20 blur-3xl animation-delay-2000"></div>
        <div className="absolute top-1/2 left-1/2 h-64 w-64 -translate-x-1/2 -translate-y-1/2 animate-pulse rounded-full bg-gradient-to-r from-purple-400 to-blue-400 opacity-10 blur-3xl animation-delay-4000"></div>

        {/* Floating Icons */}
        <div className="absolute top-10 right-20 animate-bounce opacity-30 animation-delay-1000">
          <Search className="h-8 w-8 text-purple-500" />
        </div>
        <div className="absolute bottom-20 left-20 animate-bounce opacity-30 animation-delay-3000">
          <Sparkles className="h-10 w-10 text-pink-500" />
        </div>

        {/* Main Content Card with Glass Morphism */}
        <div className="relative z-10 w-full max-w-2xl">
          <div className="rounded-3xl border border-white/20 bg-white/70 p-8 shadow-2xl backdrop-blur-xl dark:border-gray-700/50 dark:bg-gray-800/70 sm:p-12">
            {/* 404 Large Text with Gradient */}
            <div className="mb-8 text-center">
              <h1 className="bg-gradient-to-r from-blue-600 via-purple-600 to-pink-600 bg-clip-text text-9xl font-black text-transparent drop-shadow-lg sm:text-[12rem]">
                404
              </h1>
              <div className="relative -mt-8">
                <div className="absolute inset-0 flex items-center justify-center">
                  <div className="h-1 w-32 bg-gradient-to-r from-blue-600 via-purple-600 to-pink-600 opacity-50 blur-sm"></div>
                </div>
                <div className="relative flex items-center justify-center">
                  <div className="h-0.5 w-32 bg-gradient-to-r from-blue-600 via-purple-600 to-pink-600"></div>
                </div>
              </div>
            </div>

            {/* Title and Message */}
            <div className="mb-8 space-y-3 text-center">
              <h2 className="text-3xl font-bold text-gray-900 dark:text-white sm:text-4xl">
                {pageTitle}
              </h2>
              <p className="text-lg text-gray-600 dark:text-gray-300">
                {pageMessage}
              </p>
              <p className="text-sm text-gray-500 dark:text-gray-400">
                Sepertinya Anda tersesat di dunia digital kami 🌌
              </p>
            </div>

            {/* Action Buttons */}
            <div className="flex flex-col gap-4 sm:flex-row sm:justify-center">
              <Button 
                onClick={handleGoBack} 
                variant="outline" 
                size="lg"
                className="group relative overflow-hidden border-2 border-purple-500/50 bg-white/50 text-purple-700 transition-all hover:border-purple-500 hover:bg-purple-50 hover:shadow-lg dark:bg-gray-800/50 dark:text-purple-300 dark:hover:bg-purple-900/30"
              >
                <ArrowLeft className="mr-2 h-5 w-5 transition-transform group-hover:-translate-x-1" />
                Kembali
              </Button>
              <Button 
                onClick={handleGoHome}
                size="lg"
                className="group relative overflow-hidden bg-gradient-to-r from-blue-600 via-purple-600 to-pink-600 text-white shadow-lg transition-all hover:shadow-xl hover:shadow-purple-500/50"
              >
                <Home className="mr-2 h-5 w-5 transition-transform group-hover:scale-110" />
                Ke Beranda
                <div className="absolute inset-0 -translate-x-full bg-gradient-to-r from-transparent via-white/20 to-transparent transition-transform duration-500 group-hover:translate-x-full"></div>
              </Button>
            </div>

            {/* Decorative Elements */}
            <div className="mt-8 flex items-center justify-center gap-2 text-sm text-gray-500 dark:text-gray-400">
              <Sparkles className="h-4 w-4 animate-pulse text-purple-500" />
              <span>Jangan khawatir, ini bukan akhir dari perjalanan Anda</span>
              <Sparkles className="h-4 w-4 animate-pulse text-pink-500" />
            </div>
          </div>

          {/* Floating Particles */}
          <div className="pointer-events-none absolute -top-4 left-4 h-2 w-2 animate-ping rounded-full bg-purple-500 opacity-75"></div>
          <div className="pointer-events-none absolute -bottom-4 right-4 h-3 w-3 animate-ping rounded-full bg-pink-500 opacity-75 animation-delay-2000"></div>
          <div className="pointer-events-none absolute top-1/2 -left-4 h-2 w-2 animate-ping rounded-full bg-blue-500 opacity-75 animation-delay-4000"></div>
        </div>

        {/* Custom Animation Styles */}
        <style>{`
          @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-20px); }
          }
          .animation-delay-1000 { animation-delay: 1s; }
          .animation-delay-2000 { animation-delay: 2s; }
          .animation-delay-3000 { animation-delay: 3s; }
          .animation-delay-4000 { animation-delay: 4s; }
        `}</style>
      </div>
    </>
  );
}
