import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';

// base './' => the built site works from any folder or sub-path (plain static hosting).
export default defineConfig({
  base: './',
  plugins: [react()],
  build: {
    target: 'es2022',
    chunkSizeWarningLimit: 2000,
    rollupOptions: {
      output: {
        manualChunks(id) {
          if (id.includes('node_modules/three')) return 'three';
          if (id.includes('node_modules/@react-three') || id.includes('node_modules/postprocessing')) return 'r3f';
          if (id.includes('node_modules/gsap')) return 'gsap';
        },
      },
    },
  },
  server: { port: 5173, host: true },
});
