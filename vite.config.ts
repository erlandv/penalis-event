import { defineConfig } from 'vite';

export default defineConfig({
  base: './',
  build: {
    outDir: 'build',
    emptyOutDir: true,
    manifest: 'manifest.json',
    target: 'es2020',
    rollupOptions: {
      input: {
        ticket: 'src/ticket.ts',
        checkin: 'src/checkin.ts',
      },
    },
  },
});
