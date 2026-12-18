import '../css/app.css';

import { createInertiaApp, router } from '@inertiajs/react';
import type { ComponentType } from 'react';
import { createRoot, hydrateRoot } from 'react-dom/client';

import { AppReady } from '@/components/AppReady';
import { syncDocumentLanguage } from '@/lib/locale';
import { resolvePage } from '@/lib/pages';
import { pageTitle } from '@/lib/title';
import type { SharedProps } from '@/types';

// Pages that belong to no module live in resources/js/pages; module pages in app/Modules/<Name>/Pages (plan 1.2).
const pages = {
    // Vitest files next to the pages are not pages.
    ...import.meta.glob<{ default: ComponentType }>(['./pages/**/*.tsx', '!**/*.test.tsx']),
    ...import.meta.glob<{ default: ComponentType }>(['../../app/Modules/*/Pages/**/*.tsx', '!**/*.test.tsx']),
};

// <html lang dir> follows the page's language on every visit, not only on the first response (D-109).
router.on('navigate', (event) => syncDocumentLanguage(event.detail.page.props as Partial<SharedProps>));

void createInertiaApp({
    title: (title, page) => pageTitle(title, page?.props),
    resolve: async (name) => (await resolvePage(name, pages)).default,
    setup({ el, App, props }) {
        syncDocumentLanguage(props.initialPage.props as Partial<SharedProps>);

        // Pages rendered by the SSR server (ssr.tsx) arrive with HTML inside the root: hydrate it.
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
