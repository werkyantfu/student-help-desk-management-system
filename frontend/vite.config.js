import { defineConfig, loadEnv } from 'vite';
import vue from '@vitejs/plugin-vue';

export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, process.cwd(), '');

  return {
    plugins: [vue()],

    server: {
      port: 5173,

      /*
       * In development the Vue app runs on http://localhost:5173.
       * All /api/* requests are proxied transparently to Laravel so:
       *   - No CORS preflight is triggered (same-origin from the browser's view)
       *   - Vite strips nothing — /api/health stays /api/health on Laravel
       *
       * VITE_API_BASE_URL is intentionally NOT set in .env.local for local dev;
       * http.js falls back to '/api' (relative) which the proxy handles.
       * Set VITE_API_BASE_URL=https://api.example.com only for production builds.
       */
      proxy: {
        '/api': {
          target: env.VITE_BACKEND_URL || 'http://127.0.0.1:8000',
          changeOrigin: true,
          // Do NOT rewrite — Laravel expects the full /api/... path
        },
      },
    },

    css: {
      postcss: './postcss.config.js',
    },
  };
});
