// Server-side rendering entry (D-142): `npm run build` bundles it into build/ssr/ssr.js, which the spmb-ssr
// service runs (`node build/ssr/ssr.js`, port 13714). App\Libraries\Inertia\Ssr POSTs the page object to
// /render; the answer {head, body} is embedded by app/Views/inertia.php and hydrated by app.tsx.
import { createInertiaApp } from '@inertiajs/react';
import createServer from '@inertiajs/react/server';
import type { ComponentType } from 'react';
import { renderToString } from 'react-dom/server';

import { resolvePage } from '@/lib/pages';
import type { SharedProps } from '@/types';

// Same page map as app.tsx, loaded eagerly: the server bundle is one file.
const pages = {
    // Vitest files next to the pages are not pages.
    ...import.meta.glob<{ default: ComponentType }>(['./pages/**/*.tsx', '!**/*.test.tsx']),
    ...import.meta.glob<{ default: ComponentType }>(['../../app/Modules/*/Pages/**/*.tsx', '!**/*.test.tsx']),
};

const port = Number(process.env.SSR_PORT ?? 13714);

createServer(
    (page) =>
        createInertiaApp({
            page,
            render: renderToString,
            title: (title) => {
                const school = (page.props as Partial<SharedProps>).school?.name ?? 'SPMB';

                return title ? `${title} · ${school}` : school;
            },
            resolve: async (name) => (await resolvePage(name, pages)).default,
            setup: ({ App, props }) => <App {...props} />,
        }),
    { port },
);
