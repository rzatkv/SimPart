import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';

export default defineConfig({
    // Vite base from env — ONE config file, never two:
    //   VITE_BASE=/SimPart/  → gh-pages demo build (https://rzatkv.github.io/SimPart/)
    //   VITE_BASE=/ (default) → production Laravel serve (domain root)
    base: process.env.VITE_BASE || '/',
    plugins: [
        laravel({
            input: 'resources/js/app.js',
            refresh: true,
        }),
        tailwindcss(),
        vue({
            template: {
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
            },
        }),
    ],
});
