// Vite build for the React + Inertia frontend (D-132). The old Tailwind CLI + esbuild build still runs
// side by side (`npm run build:legacy`) until the switch; both write into public/build/ without clashing:
// Vite only writes public/build/.vite/manifest.json and public/build/assets/.
import { fileURLToPath, URL } from 'node:url';

import { mkdirSync, rmSync, writeFileSync } from 'node:fs';

import tailwindcss from '@tailwindcss/vite';
import react from '@vitejs/plugin-react';
import { defineConfig, type Plugin } from 'vite';

const hotFile = 'public/build/hot';

/** While `npm run dev` runs, public/build/hot holds the dev server URL; App\Libraries\Inertia\Vite reads it. */
function hot(): Plugin {
    return {
        name: 'spmb-hot-file',
        apply: 'serve',
        configureServer(server) {
            server.httpServer?.once('listening', () => {
                mkdirSync('public/build', { recursive: true });
                const base = server.config.base.replace(/\/$/, '');
                writeFileSync(hotFile, `http://${server.config.server.host}:${server.config.server.port}${base}`);
            });
            const clean = () => rmSync(hotFile, { force: true });
            process.once('exit', clean);
            process.once('SIGINT', () => process.exit());
            process.once('SIGTERM', () => process.exit());
        },
    };
}

export default defineConfig({
    plugins: [react(), tailwindcss(), hot()],
    publicDir: false,
    // Assets are served from /build/ (public/build): chunk imports and preload links need that prefix.
    base: '/build/',
    resolve: {
        alias: {
            '@': fileURLToPath(new URL('./resources/js', import.meta.url)),
            '@modules': fileURLToPath(new URL('./app/Modules', import.meta.url)),
        },
    },
    build: {
        outDir: 'public/build',
        emptyOutDir: false,
        assetsDir: 'assets',
        manifest: true,
        rollupOptions: {
            input: ['resources/js/app.tsx'],
        },
    },
    // `npm run build:ssr` (D-142): one self-contained build/ssr/ssr.js, so the spmb-ssr image needs no node_modules.
    ssr: {
        noExternal: true,
    },
    server: {
        // `npm run dev`: the hot() plugin writes public/build/hot so the PHP side loads assets from here.
        host: '127.0.0.1',
        port: 5173,
        strictPort: true,
        cors: true,
    },
});
