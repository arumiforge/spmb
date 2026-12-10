import '../css/react.css';

import { createInertiaApp } from '@inertiajs/react';
import type { ComponentType } from 'react';
import { createRoot, hydrateRoot } from 'react-dom/client';

import { AppReady } from '@/components/AppReady';
import { resolvePage } from '@/lib/pages';

// Pages that belong to no module live in resources/js/pages; module pages in app/Modules/<Name>/Pages (plan 1.2).
const pages = {
    // Vitest files next to the pages are not pages.
    ...import.meta.glob<{ default: ComponentType }>(['./pages/**/*.tsx', '!**/*.test.tsx']),
    ...import.meta.glob<{ default: ComponentType }>(['../../app/Modules/*/Pages/**/*.tsx', '!**/*.test.tsx']),
};

void createInertiaApp({
    title: (title) => {
        const school = document.querySelector<HTMLMetaElement>('meta[name="application-name"]')?.content ?? 'SPMB';

        return title ? `${title} · ${school}` : school;
    },
    resolve: async (name) => (await resolvePage(name, pages)).default,
    setup({ el, App, props }) {
        // Pages rendered by spmb-ssr (D-142) arrive with HTML inside #app: hydrate it instead of rendering again.
        if (el.hasAttribute('data-server-rendered')) {
            hydrateRoot(
                el,
                <AppReady el={el}>
                    <App {...props} />
                </AppReady>,
            );
        } else {
            createRoot(el).render(
                <AppReady el={el}>
                    <App {...props} />
                </AppReady>,
            );
        }
    },
    progress: { color: 'var(--brand)' },
});
