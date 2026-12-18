import { createInertiaApp } from '@inertiajs/react';
import { act, fireEvent, render, screen, waitFor } from '@testing-library/react';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import PublicLayout from '@/layouts/PublicLayout';

import { asistenProps } from './asisten/test-fixtures';
import { publicPage, siteChrome } from './fixtures';
import { shouldShowPopup } from './popup-memory';
import type { SiteChrome } from './types';

function Page() {
    return (
        <PublicLayout>
            <p>Isi halaman</p>
        </PublicLayout>
    );
}

async function mount(site: SiteChrome) {
    const page = publicPage('Situs/Beranda', site);
    let app: React.ReactElement | null = null;

    await createInertiaApp({
        page,
        resolve: () => Page,
        setup: ({ App, props }) => {
            app = <App {...props} />;
        },
    });

    return render(app!);
}

describe('PublicLayout', () => {
    beforeEach(() => {
        localStorage.clear();
        Object.defineProperty(window, 'matchMedia', {
            configurable: true,
            value: () => ({ matches: false, addEventListener() {}, removeEventListener() {} }),
        });
    });

    afterEach(() => {
        vi.useRealTimers();
    });

    it('shows the menu links, the register button, contact and the page', async () => {
        await mount(siteChrome());

        expect(screen.getByText('Isi halaman')).toBeInTheDocument();
        expect(screen.getAllByRole('link', { name: 'Persyaratan' })[0]).toHaveAttribute('href', '/persyaratan');
        expect(screen.getByRole('link', { name: /Daftar/ })).toHaveAttribute('href', '/daftar');
        expect(screen.getByText('Jl. Contoh 1')).toBeInTheDocument();
        // Language links are plain links, so the server sets the language.
        expect(screen.getAllByRole('link', { name: /العربية/ })[0]).toHaveAttribute('href', '/ar/baru');
    });

    it('rotates the news ticker and stops when paused', async () => {
        vi.useFakeTimers();
        await mount(
            siteChrome({
                ticker: {
                    interval: 3000,
                    items: [
                        { text: 'Berita satu', url: null, external: false },
                        { text: 'Berita dua', url: '/jadwal', external: false },
                    ],
                },
            }),
        );

        expect(screen.getByText('Berita satu')).toBeInTheDocument();
        act(() => vi.advanceTimersByTime(3000));
        expect(screen.getByText('Berita dua')).toBeInTheDocument();

        fireEvent.click(screen.getByRole('button', { name: 'Hentikan pergantian berita' }));
        act(() => vi.advanceTimersByTime(9000));
        expect(screen.getByText('Berita dua')).toBeInTheDocument();
    });

    it('opens the popup once and remembers that it was closed', async () => {
        const popup = {
            title: 'Pengumuman',
            html: '<p>Isi popup</p>',
            image: null,
            attachment: null,
            button: null,
            frequency: 'once' as const,
            version: 3,
            preview: false,
        };
        await mount(siteChrome({ popup }));

        await waitFor(() => expect(screen.getByText('Isi popup')).toBeInTheDocument());
        fireEvent.click(screen.getByRole('button', { name: 'Tutup' }));

        await waitFor(() => expect(screen.queryByText('Isi popup')).not.toBeInTheDocument());
        expect(shouldShowPopup(3, 'once')).toBe(false);
        expect(shouldShowPopup(4, 'once')).toBe(true);
        expect(shouldShowPopup(3, 'always')).toBe(true);
    });

    it('shows the Tanya Asisten button only while the widget is on', async () => {
        const off = await mount(siteChrome());
        expect(screen.queryByRole('button', { name: 'Tanya asisten' })).not.toBeInTheDocument();
        off.unmount();

        await mount(siteChrome({ asisten: asistenProps() }));
        fireEvent.click(screen.getByRole('button', { name: 'Tanya asisten' }));

        expect(await screen.findByRole('dialog', { name: 'Tanya Asisten' })).toBeInTheDocument();
        expect(screen.getByRole('button', { name: 'Biaya' })).toBeInTheDocument();
    });
});
