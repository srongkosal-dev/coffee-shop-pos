import react from '@vitejs/plugin-react'
import { defineConfig } from 'vite'

// The React server forwards API calls and uploaded images to Laravel
// (http://127.0.0.1:8000), so the whole app works through ONE address and
// the browser never needs cross-origin (CORS) requests.
const proxy = {
  '/api': { target: 'http://127.0.0.1:8000', changeOrigin: true },
  '/uploads': { target: 'http://127.0.0.1:8000', changeOrigin: true },
}

export default defineConfig({
  plugins: [react()],
  // npm run dev → development server
  server: { port: 5173, proxy },
  // npm run preview → the production build (used by host.bat for sharing).
  // allowedHosts lets the temporary Cloudflare tunnel address reach it.
  preview: { host: '127.0.0.1', port: 4173, strictPort: true, proxy, allowedHosts: ['.trycloudflare.com', 'localhost', '127.0.0.1'] },
})
