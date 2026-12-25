import { fileURLToPath } from 'node:url';
import { defineConfig } from 'vite';

const path = (relative) => fileURLToPath(new URL(relative, import.meta.url));

// Named after the library, so the tests can hold back or refuse one.
const libraryName = ({ moduleIds }) => (moduleIds.some((id) => id.includes('flatpickr')) ? 'flatpickr.js' : '[name].js');

export default defineConfig({
    base: './',
    build: {
        outDir: path('./dist'),
        emptyOutDir: true,
        rollupOptions: {
            input: path('./app.js'),
            output: { entryFileNames: 'app.js', chunkFileNames: libraryName, assetFileNames: '[name][extname]' },
        },
    },
});
