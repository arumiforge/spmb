// Server-side rendering entry (D-142). `pnpm run build` bundles it into bootstrap/ssr/ssr.js; Laravel's Inertia
// SSR gateway posts each page object to it (`php artisan inertia:start-ssr`, port SSR_PORT, default 13714) and
// the root Blade view embeds the returned head and body, which app.tsx then hydrates.
import { createInertiaApp } from '@inertiajs/react';
import createServer from '@inertiajs/react/server';
import type { ComponentType } from 'react';
import { renderToString } from 'react-dom/server';

import { resolvePage } from '@/lib/pages';
import { pageTitle } from '@/lib/title';

// Same page map as app.tsx, loaded eagerly: the server bundle is one file.
const pages = {
    // Vitest files next to the pages are not pages.
    ...import.meta.glob<{ default: ComponentType }>(['./pages/**/*.tsx', '!**/*.test.tsx'], { eager: true }),
    ...import.meta.glob<{ default: ComponentType }>(['../../app/Modules/*/Pages/**/*.tsx', '!**/*.test.tsx'], {
        eager: true,
    }),
};

const port = Number(process.env.SSR_PORT ?? 13714);

createServer(
    (page) =>
        createInertiaApp({
            page,
            render: renderToString,
            title: (title) => pageTitle(title, page.props),
            resolve: async (name) => (await resolvePage(name, pages)).default,
            setup: ({ App, props }) => <App {...props} />,
        }),
    { port },
);
