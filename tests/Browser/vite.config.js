import { fileURLToPath } from 'node:url';
import { defineConfig } from 'vite';

const path = (relative) => fileURLToPath(new URL(relative, import.meta.url));

export default defineConfig({
    base: './',
    build: {
        outDir: path('./dist'),
        emptyOutDir: true,
        rollupOptions: {
            input: path('./app.js'),
            output: { entryFileNames: 'app.js', chunkFileNames: '[name].js', assetFileNames: '[name][extname]' },
        },
    },
});
