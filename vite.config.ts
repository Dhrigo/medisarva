// @ts-ignore
import tailwindcss from '@tailwindcss/vite';
import react from '@vitejs/plugin-react';
import fs from 'fs';
import laravel from 'laravel-vite-plugin';
import { resolve } from 'node:path';
import { defineConfig, loadEnv } from 'vite';

export default defineConfig(({ mode }) => {
    // Load env variables
    const env = loadEnv(mode, process.cwd(), '');

    // Cek VITE_DEV_SERVER
    const isDevServer = env.VITE_DEV_SERVER === 'true';

    // Log configuration for debugging
    if (isDevServer) {
        console.log('🔧 Vite Dev Server Configuration:');
        console.log('   Host:', env.VITE_HMR_HOST || 'api-apps.dhrigo.biz.id');
        console.log('   Port:', env.VITE_HMR_PORT || '5173');
        console.log('   WebSocket URL: wss://' + (env.VITE_HMR_HOST || 'api-apps.dhrigo.biz.id'));
    }

    return {
        plugins: [
            laravel({
                input: ['resources/css/app.css', 'resources/js/app.tsx'],
                ssr: 'resources/js/ssr.tsx',
                refresh: true,
            }),
            react(),
            tailwindcss(),
        ],
        esbuild: {
            jsx: 'automatic',
        },
        resolve: {
            alias: {
                '@': resolve(__dirname, 'resources/js'),
                'ziggy-js': resolve(__dirname, 'vendor/tightenco/ziggy'),
            },
        },
        build: {
            // Increase chunk size warning limit
            chunkSizeWarningLimit: 1000,
            // Minify with terser for better handling of eval
            minify: 'terser',
            terserOptions: {
                compress: {
                    // Remove console logs in production
                    drop_console: true,
                    drop_debugger: true,
                },
            } as any,
            rollupOptions: {
                output: {
                    // Manual chunks for better code splitting
                    manualChunks: {
                        // Vendor chunks
                        'vendor-react': ['react', 'react-dom'],
                        'vendor-inertia': ['@inertiajs/react'],
                        'vendor-radix': [
                            '@radix-ui/react-dialog',
                            '@radix-ui/react-dropdown-menu',
                            '@radix-ui/react-label',
                            '@radix-ui/react-select',
                            '@radix-ui/react-slot',
                            '@radix-ui/react-tabs',
                            '@radix-ui/react-alert-dialog',
                            '@radix-ui/react-popover',
                        ],
                        'vendor-ui': [
                            'sonner',
                            'lucide-react',
                            'framer-motion',
                        ],
                        // Separate lottie to its own chunk
                        'vendor-lottie': ['lottie-react'],
                        // TinyMCE in separate chunk
                        'vendor-tinymce': ['tinymce'],
                        // Charts
                        'vendor-charts': ['recharts'],
                    },
                },
                // Suppress eval warnings for known safe libraries
                onwarn(warning, warn) {
                    // Suppress eval warnings from lottie-react (it's safe in this context)
                    if (warning.code === 'EVAL' && (warning.id?.includes('lottie') || warning.id?.includes('lottie-react'))) {
                        return;
                    }
                    warn(warning);
                },
            },
        },
        optimizeDeps: {
            include: [
                // Pre-bundle TinyMCE community submodules used via dynamic import to avoid re-optimizing
                'tinymce/tinymce',
                'tinymce/icons/default/icons',
                'tinymce/themes/silver',
                'tinymce/models/dom',
                'tinymce/plugins/lists',
                'tinymce/plugins/link',
                'tinymce/plugins/code',
                'tinymce/plugins/help',
            ],
            // Force re-optimization on dev server start to prevent "Outdated Optimize Dep" cache mismatches
            force: isDevServer,
        },
        server: isDevServer
            ? {
                host: '0.0.0.0', // bisa diakses dari LAN/WAN
                port: parseInt(env.VITE_HMR_PORT) || 5173,
                origin: 'https://api-apps-dht.dhrigo.biz.id', // Public URL for hot file
                cors: {
                    origin: '*',
                    methods: ['GET', 'HEAD', 'PUT', 'PATCH', 'POST', 'DELETE'],
                    preflightContinue: true,
                    optionsSuccessStatus: 204
                },
                strictPort: true,
                hmr: false, // Disabled until nginx/apache WebSocket proxy is configured
                allowedHosts: [
                    'api-apps-dht.dhrigo.biz.id'
                ],
                watch: {
                    usePolling: true,
                    interval: 1000,
                },
            }
            : undefined, // kalau VITE_DEV_SERVER != true, pakai default
    };
});
