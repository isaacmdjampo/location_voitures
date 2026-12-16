import { defineConfig } from "vite";
import vue from "@vitejs/plugin-vue";
import tailwindcss from "@tailwindcss/vite";

// En développement, /api et /sanctum sont redirigés vers Laravel (php artisan serve → port 8000) :
// le navigateur voit une seule origine, les cookies de session fonctionnent sans réglage CORS.
const API = process.env.VITE_API_PROXY || "http://127.0.0.1:8000";

export default defineConfig({
  plugins: [vue(), tailwindcss()],
  server: {
    proxy: {
      "/api": { target: API, changeOrigin: true },
      "/sanctum": { target: API, changeOrigin: true },
      "/storage": { target: API, changeOrigin: true },
    },
  },
  preview: {
    proxy: {
      "/api": { target: API, changeOrigin: true },
      "/sanctum": { target: API, changeOrigin: true },
      "/storage": { target: API, changeOrigin: true },
    },
  },
});
