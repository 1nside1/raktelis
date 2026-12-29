import tailwindcss from '@tailwindcss/vite'
import react from '@vitejs/plugin-react'
import { defineConfig } from 'vite'

export default defineConfig({
  plugins: [react(), tailwindcss()],
  server: {
    // Locally React runs on port 5173 and Laravel on port 8000. Forwarding /api
    // makes them look like one site, which is how it works on Render.
    proxy: { '/api': 'http://127.0.0.1:8000' },
  },
})
