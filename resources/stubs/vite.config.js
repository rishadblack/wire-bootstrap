import laravel from 'laravel-vite-plugin';
import { defineConfig } from 'vite';

export default defineConfig({
    css: {
        preprocessorOptions: {
            scss: {
                quietDeps: true,
                silenceDeprecations: ['import'],
            },
        },
    },
    plugins: [
        laravel({
            input: ['resources/scss/app.scss', '__WB_SCRIPT__'],
            refresh: true,
        }),
    ],
});
