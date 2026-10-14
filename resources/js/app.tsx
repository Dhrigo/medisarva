import '../css/app.css';

import { createInertiaApp, type ResolvedComponent, router } from '@inertiajs/react';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createRoot } from 'react-dom/client';
import { initializeTheme } from './hooks/use-appearance';

import axios from 'axios';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';


// Axios config (tanpa meta csrf-token)
axios.defaults.withCredentials = true;
axios.defaults.xsrfCookieName = 'XSRF-TOKEN';
axios.defaults.xsrfHeaderName = 'X-XSRF-TOKEN';
axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

axios.interceptors.response.use(
  (response) => response,
  async (error) => {
    const original = error.config as typeof error.config & { _csrfRetried?: boolean };
    if (error.response?.status === 419 && !original?._csrfRetried) {
      if (original) original._csrfRetried = true;
      try {
        await axios.get('/sanctum/csrf-cookie');
        return axios(error.config);
      } catch (err) {
        return Promise.reject(err);
      }
    }
    return Promise.reject(error);
  }
);

// Sesi kedaluwarsa (419) pada request Inertia: tanpa ini, Inertia menampilkan
// dialog error mentah di semua halaman. Alihkan ke login agar pengguna bisa
// masuk kembali; return false menekan dialog bawaan.
router.on('httpException', (event) => {
  if (event.detail.response.status === 419) {
    window.location.href = '/login';
    return false;
  }
});

createInertiaApp({
  title: (title) => (title ? `${title} - ${appName}` : appName),
  resolve: (name) =>
        resolvePageComponent<{ default: ResolvedComponent }>(
            `./pages/${name}.tsx`,
            import.meta.glob<{ default: ResolvedComponent }>('./pages/**/*.tsx'),
        ).then((module) => module.default),
  setup({ el, App, props }) {
    const root = createRoot(el);

    root.render(<App {...props} />);
  },
  progress: {
    color: '#4B5563',
  },
});

// This will set light / dark mode on load...
initializeTheme();
