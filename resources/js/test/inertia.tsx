import { createInertiaApp } from '@inertiajs/react';
import { render } from '@testing-library/react';
import type { ComponentType, ReactElement } from 'react';

import type { SharedProps } from '@/types';

/** Inertia's page object, taken from createInertiaApp so tests need no direct @inertiajs/core import. */
export type InertiaPage = NonNullable<NonNullable<Parameters<typeof createInertiaApp>[0]>['page']>;

/** Shared props of a neutral demo school (never a real one, D-165). */
export function sharedProps(overrides: Partial<SharedProps> = {}): SharedProps {
    const locale = overrides.locale ?? 'id';

    return {
        auth: { user: null },
        can: [],
        menu: [],
        school: { name: 'Sekolah Contoh', shortName: 'Contoh', tagline: '', logo: null, primaryColor: '#3b5bdb' },
        errors: {},
        locale,
        dir: locale === 'ar' ? 'rtl' : 'ltr',
        languages: [
            { code: 'id', name: 'Bahasa Indonesia', label: 'ID', dir: 'ltr', url: '/' },
            { code: 'en', name: 'English', label: 'EN', dir: 'ltr', url: '/en' },
            { code: 'ar', name: 'العربية', label: 'AR', dir: 'rtl', url: '/ar' },
        ],
        urls: {
            home: '/',
            dashboard: '/demo/dasbor',
            profile: '/profil',
            password: '/profil/kata-sandi',
            login: '/masuk',
            logout: '/keluar',
            guide: '/panduan',
        },
        t: {},
        features: [],
        ...overrides,
    };
}

export function pageObject(component: string, props: Record<string, unknown>, url = '/'): InertiaPage {
    return {
        component,
        url,
        version: 'test',
        encryptHistory: false,
        clearHistory: false,
        flash: {},
        props,
    } as unknown as InertiaPage;
}

/** Mounts a page through the real Inertia app, so usePage, Link and Head behave as in the browser. */
export async function renderPage(
    component: string,
    Page: ComponentType,
    props: Record<string, unknown>,
    url = '/',
): Promise<ReturnType<typeof render>> {
    let app: ReactElement | null = null;

    await createInertiaApp({
        page: pageObject(component, props, url),
        resolve: () => Page,
        setup: ({ App, props: appProps }) => {
            app = <App {...appProps} />;
        },
    });

    if (!app) {
        throw new Error('Inertia did not render the page.');
    }

    return render(app);
}
