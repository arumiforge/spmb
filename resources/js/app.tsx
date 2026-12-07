import '../css/react.css';

import { createInertiaApp } from '@inertiajs/react';
import type { ComponentType } from 'react';
import { createRoot } from 'react-dom/client';

import { resolvePage } from '@/lib/pages';

// Pages that belong to no module live in resources/js/pages; module pages in app/Modules/<Name>/Pages (plan 1.2).
const pages = {
    ...import.meta.glob<{ default: ComponentType }>('./pages/**/*.tsx'),
    ...import.meta.glob<{ default: ComponentType }>('../../app/Modules/*/Pages/**/*.tsx'),
};

void createInertiaApp({
    title: (title) => {
        const school = document.querySelector<HTMLMetaElement>('meta[name="application-name"]')?.content ?? 'SPMB';

        return title ? `${title} · ${school}` : school;
    },
    resolve: async (name) => (await resolvePage(name, pages)).default,
    setup({ el, App, props }) {
        createRoot(el).render(<App {...props} />);
    },
    progress: { color: 'var(--brand)' },
});
