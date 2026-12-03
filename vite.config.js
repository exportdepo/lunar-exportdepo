import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/css/filament/exportdepo/theme.css'],
            refresh: true,
            buildDirectory: 'build_2',
        }),
        tailwindcss(),
    ],
    build: {
        outDir: 'public/build_2',
        emptyOutDir: true,
    },
});
