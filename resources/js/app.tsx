import '../css/app.css';

import { createInertiaApp, router } from '@inertiajs/react';
import type { ComponentType } from 'react';
import { createRoot, hydrateRoot } from 'react-dom/client';

import { AppReady } from '@/components/AppReady';
import { installErrorReporter } from '@/lib/error-reporter';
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

// The page name goes with error reports (D-222); uncaught errors and rejections are reported to POST /errors.
let currentComponent: string | undefined;
const errorReporter = installErrorReporter({ component: () => currentComponent });
// React's own defaults print these errors; replacing the callbacks keeps them in the console.
const rootErrorOptions = {
    onUncaughtError: (error: unknown) => {
        console.error(error);
        errorReporter?.report(error);
    },
    onCaughtError: (error: unknown) => {
        console.error(error);
        errorReporter?.report(error);
    },
};

// <html lang dir> follows the page's language on every visit, not only on the first response (D-109).
router.on('navigate', (event) => {
    currentComponent = event.detail.page.component;
    syncDocumentLanguage(event.detail.page.props as Partial<SharedProps>);
});

void createInertiaApp({
    title: (title, page) => pageTitle(title, page?.props),
    resolve: async (name) => (await resolvePage(name, pages)).default,
    setup({ el, App, props }) {
        currentComponent = props.initialPage.component;
        syncDocumentLanguage(props.initialPage.props as Partial<SharedProps>);

        // Pages rendered by the SSR server (ssr.tsx) arrive with HTML inside the root: hydrate it.
        if (el.hasAttribute('data-server-rendered')) {
            hydrateRoot(
                el,
                <AppReady el={el}>
                    <App {...props} />
                </AppReady>,
                rootErrorOptions,
            );
        } else {
            createRoot(el, rootErrorOptions).render(
                <AppReady el={el}>
                    <App {...props} />
                </AppReady>,
            );
        }
    },
    progress: { color: 'var(--brand)' },
});
