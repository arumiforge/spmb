// @vitest-environment node
import { createInertiaApp } from '@inertiajs/react';
import { renderToString } from 'react-dom/server';
import { describe, expect, it } from 'vitest';

import { publicPage, siteChrome } from '@/components/public/fixtures';

import Beranda from './Beranda';

/** Renders a page the way resources/js/ssr.tsx does (no DOM: Node only). */
async function ssr(page: ReturnType<typeof publicPage>) {
    const result = await createInertiaApp({
        page,
        render: renderToString,
        title: (title) => (title ? `${title} · SMP Contoh` : 'SMP Contoh'),
        resolve: () => Beranda,
        setup: ({ App, props }) => <App {...props} />,
    });

    if (!result) {
        throw new Error('No SSR result');
    }

    return result;
}

describe('Situs/Beranda on the server', () => {
    it('renders the hero, the shell and the page object to a string', async () => {
        const { head, body } = await ssr(publicPage('Situs/Beranda'));

        expect(body).toContain('data-server-rendered="true"');
        expect(body).toContain('<script data-page="app" type="application/json">');
        expect(body).toContain('SMP Contoh');
        expect(body).toContain('Tampilan baru sedang disiapkan');
        expect(body).toContain('href="/daftar"');
        expect(body).toContain('Masuk Petugas');
        expect(head.join('')).toContain('Sistem Penerimaan Murid Baru (SPMB) · SMP Contoh');
    });

    it('renders the first ticker item, but never the popup, on the server', async () => {
        const site = siteChrome({
            ticker: {
                interval: 5000,
                items: [
                    { text: 'Gelombang 1 dibuka', url: null, external: false },
                    { text: 'Kedua', url: null, external: false },
                ],
            },
            popup: {
                title: 'Pengumuman',
                html: '<p>Isi popup</p>',
                image: null,
                attachment: null,
                button: null,
                frequency: 'once',
                version: 1,
                preview: false,
            },
        });
        const { body } = await ssr(publicPage('Situs/Beranda', site));

        expect(body).toContain('Gelombang 1 dibuka');
        expect(body).not.toContain('Kedua</bdi>');
        // The popup's text is only in the page object (JSON), never rendered as a dialog.
        expect(body.replace(/<script[^>]*>.*?<\/script>/s, '')).not.toContain('Isi popup');
    });

    it('leaves out the register button when Pendaftaran is off', async () => {
        const { body } = await ssr(publicPage('Situs/Beranda', siteChrome({ register: null })));

        expect(body).not.toContain('href="/daftar"');
    });
});
