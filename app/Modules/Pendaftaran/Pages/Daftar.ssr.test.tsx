// @vitest-environment node
import { createInertiaApp } from '@inertiajs/react';
import type { Page } from '@inertiajs/core';
import { renderToString } from 'react-dom/server';
import { describe, expect, it } from 'vitest';

import Daftar from './Daftar';
import DaftarSelesai from './DaftarSelesai';
import { daftarProps, selesaiProps } from './daftar/test-fixtures';

/** Renders a page the way resources/js/ssr.tsx does: no window, document or localStorage. */
async function ssr(component: string, Component: () => React.ReactNode, props: object) {
    const page = {
        component,
        url: '/daftar',
        version: 'v1',
        encryptHistory: false,
        clearHistory: false,
        flash: {},
        props,
    } as unknown as Page;
    const result = await createInertiaApp({
        page,
        render: renderToString,
        resolve: () => Component,
        setup: ({ App, props: appProps }) => <App {...appProps} />,
    });
    if (!result) {
        throw new Error('No SSR result');
    }

    return result.body;
}

describe('registration pages on the server', () => {
    it('renders the class choice of /daftar', async () => {
        const body = await ssr('Pendaftaran/Daftar', Daftar, daftarProps());

        expect(body).toContain('data-testid="daftar-class-1"');
        expect(body).toContain('data-testid="daftar-start"');
        expect(body).toContain('name="website"');
    });

    it('renders the success page', async () => {
        const body = await ssr('Pendaftaran/DaftarSelesai', DaftarSelesai, selesaiProps());

        expect(body).toContain('SPMB-2027-1-0001');
    });
});
