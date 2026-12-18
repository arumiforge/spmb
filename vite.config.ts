// Vite 8 build for the React 19 + Inertia 3 frontend (D-164, R3). laravel-vite-plugin writes the manifest and the hot
// file Laravel reads; `vite build --ssr` bundles resources/js/ssr.tsx into bootstrap/ssr/ssr.js, a single file the ssr
// container runs with Node (D-142, plan 2.6). Wayfinder generates typed route functions into resources/js/{actions,routes}.
import { fileURLToPath, URL } from 'node:url';

import tailwindcss from '@tailwindcss/vite';
import { wayfinder } from '@laravel/vite-plugin-wayfinder';
import react from '@vitejs/plugin-react';
import laravel from 'laravel-vite-plugin';
import { defineConfig } from 'vite';

export default defineConfig({
    plugins: [
        // Vitest needs neither the manifest nor the hot file, and the plugin refuses a dev server when CI is set.
        ...(process.env.VITEST
            ? []
            : [
                  laravel({
                      input: ['resources/js/app.tsx'],
                      ssr: 'resources/js/ssr.tsx',
                      refresh: true,
                  }),
              ]),
        react(),
        tailwindcss(),
        // Tests and CI runs without PHP skip the generation; the generated files are not committed.
        ...(process.env.VITEST || process.env.SKIP_WAYFINDER ? [] : [wayfinder({ formVariants: true })]),
    ],
    resolve: {
        alias: {
            '@': fileURLToPath(new URL('./resources/js', import.meta.url)),
            '@modules': fileURLToPath(new URL('./app/Modules', import.meta.url)),
        },
    },
    // One self-contained bootstrap/ssr/ssr.js, so the ssr image needs no node_modules.
    ssr: {
        noExternal: true,
    },
    build: {
        // SVGs from resources/img stay files (fingerprinted in public/build, D-229) instead of data URIs: the CSS
        // every page loads stays small, each SVG is cached on its own, and `memuat-kecil.svg#diam` needs a real file.
        assetsInlineLimit: (filePath) => (/[\\/]resources[\\/]img[\\/]/.test(filePath) ? false : undefined),
    },
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
