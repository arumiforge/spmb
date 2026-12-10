// @vitest-environment node
import type { Page } from '@inertiajs/core';
import { createInertiaApp } from '@inertiajs/react';
import { renderToString } from 'react-dom/server';
import { describe, expect, it } from 'vitest';

import Beranda from '../Beranda';
import Jadwal from '../Jadwal';
import Persyaratan from '../Persyaratan';
import { berandaProps, jadwalProps, persyaratanProps, wave } from './test-fixtures';

/** Renders a page the way resources/js/ssr.tsx does: no window, document, matchMedia or localStorage. */
async function ssr(component: string, Component: () => React.ReactNode, props: object) {
    const page = {
        component,
        url: '/',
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

describe('public Situs pages on the server (D-142)', () => {
    it('renders the home page with photos, the first one eager and the rest lazy', async () => {
        const body = await ssr(
            'Situs/Beranda',
            Beranda,
            berandaProps({
                hero: {
                    intro: 'Dibuka.',
                    banner: { state: 'open', text: 'Gelombang 1 sedang dibuka.' },
                    slides: [
                        { src: '/aset/slide-1', alt: 'Suasana SMP Contoh.' },
                        { src: '/aset/slide-2', alt: 'Suasana SMP Contoh.' },
                    ],
                },
            }),
        );

        expect(body).toContain('data-server-rendered="true"');
        expect(body).toContain('<bdi>SMP Contoh</bdi></h1>');
        expect(body).toMatch(/src="\/aset\/slide-1"[^>]*loading="eager"[^>]*fetchPriority="high"/);
        expect(body).toMatch(/src="\/aset\/slide-2"[^>]*loading="lazy"/);
        expect(body).toContain('href="/daftar"');
        expect(body).toContain('Cara mendaftar');
        expect(body).toContain('<details');
        expect(body).toContain('<strong>gratis</strong>');
        expect(body).toMatch(/<iframe[^>]*loading="lazy"/);
    });

    it('renders a long wave description open, so it reads without JavaScript', async () => {
        const long = 'Bawa map biru dan fotokopi berkas. '.repeat(10).trim();
        const body = await ssr('Situs/Jadwal', Jadwal, jadwalProps({ waves: [wave({ description: long })] }));

        expect(body).toContain('Jadwal Pendaftaran');
        expect(body).toContain(long);
        // The texts also travel in the page object (JSON): look at the markup only.
        const html = body.replace(/<script[^>]*>.*?<\/script>/s, '');
        expect(html).not.toContain('line-clamp-3');
        expect(html).not.toContain('Lihat selengkapnya');
    });

    it('renders /persyaratan in Arabic', async () => {
        const body = await ssr('Situs/Persyaratan', Persyaratan, persyaratanProps({}, { ar: true }));

        expect(body).toContain('شروط التسجيل');
        expect(body).toContain('<bdi>Kartu Keluarga</bdi>');
    });
});
