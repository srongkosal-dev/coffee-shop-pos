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
  // POS_LAN=1 (set by start-pos.bat when lan-access.txt exists) lets phones and
  // tablets on the shop Wi-Fi open http://<this PC's IP>:4173.
  preview: process.env.POS_LAN === '1'
    ? { host: '0.0.0.0', port: 4173, strictPort: true, proxy, allowedHosts: true }
    : { host: '127.0.0.1', port: 4173, strictPort: true, proxy, allowedHosts: ['.trycloudflare.com', 'localhost', '127.0.0.1'] },
})
