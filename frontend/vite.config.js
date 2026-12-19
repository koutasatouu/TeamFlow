import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
  plugins: [react(), tailwindcss()],
  // Tailwind 4 dipasang lewat plugin Vite, jadi PostCSS tidak dipakai. Konfigurasi kosong ini
  // mencegah Vite memungut postcss.config.js dari folder induk (mis. folder home) yang memicu error build.
  css: { postcss: { plugins: [] } },
});
