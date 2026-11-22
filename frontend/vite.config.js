import react from '@vitejs/plugin-react'
import { defineConfig } from 'vite'

// The React dev server (http://localhost:5173) forwards API calls and
// uploaded images to Laravel (http://127.0.0.1:8000), so the browser never
// needs cross-origin (CORS) requests during development.
export default defineConfig({
  plugins: [react()],
  server: {
    port: 5173,
    proxy: {
      '/api': { target: 'http://127.0.0.1:8000', changeOrigin: true },
      '/uploads': { target: 'http://127.0.0.1:8000', changeOrigin: true },
    },
  },
})
