import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';
import { VitePWA } from 'vite-plugin-pwa';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        tailwindcss(),
        laravel({
            input: ['resources/js/app.js'],
            refresh: true,
        }),
        vue({
            template: {
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
            },
        }),
        VitePWA({
            // Laravel serves the app, not Vite's own dev server -- generate the manifest/SW
            // but don't let the plugin inject its own <link>/<script> tags into index.html
            // (there is no Vite-built index.html; Blade does that job).
            injectRegister: null,
            // sw.js ends up at the default location (Vite's own build.outDir, i.e.
            // public/build/sw.js) with a default scope of /build/ -- that's fine here: with
            // navigateFallback disabled below, this worker only ever precaches fingerprinted
            // JS/CSS, which all genuinely live under /build/ anyway. (An earlier attempt to
            // force scope=/ by moving sw.js to the site root broke precaching instead --
            // vite-plugin-pwa always points the manifest.webmanifest precache entry at a bare
            // filename assumed to sit next to sw.js, so splitting them into different
            // directories made that fetch 404 and silently failed the SW install.)
            manifest: {
                name: 'WeGrowTogetherr',
                short_name: 'WeGrowTogetherr',
                description: 'Fractional property co-ownership for Indian retail investors',
                start_url: '/dashboard',
                scope: '/',
                display: 'standalone',
                background_color: '#0a0a0a',
                theme_color: '#0a0a0a',
                icons: [
                    { src: '/icons/icon-192.png', sizes: '192x192', type: 'image/png' },
                    { src: '/icons/icon-512.png', sizes: '512x512', type: 'image/png' },
                    { src: '/icons/maskable-512.png', sizes: '512x512', type: 'image/png', purpose: 'maskable' },
                ],
            },
            workbox: {
                // Navigation requests go through Laravel/Inertia, not a cached app-shell --
                // this app is session-auth'd server-rendered-first, so caching HTML would
                // risk serving a stale authenticated page. Only cache static build assets.
                navigateFallback: null,
                globPatterns: ['**/*.{js,css,woff2}'],
            },
            registerType: 'autoUpdate',
        }),
    ],
});
