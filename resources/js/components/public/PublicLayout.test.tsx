import { createInertiaApp } from '@inertiajs/react';
import { act, fireEvent, render, screen, waitFor } from '@testing-library/react';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import PublicLayout from '@/layouts/PublicLayout';

import { LANGUAGE_KEY } from './language-memory';
import { asistenProps, publicPage, siteChrome } from './fixtures';
import { shouldShowPopup } from './popup-memory';
import type { SiteChrome } from './types';

function Page() {
    return (
        <PublicLayout>
            <p>Isi halaman</p>
        </PublicLayout>
    );
}

async function mount(site: SiteChrome | null, url = '/baru', props: Record<string, unknown> = {}) {
    const page = publicPage('Situs/Beranda', site, 'id', url);
    Object.assign(page.props, props);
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
        sessionStorage.clear();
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

        // The label alone tells the state; a pressed state on top would read as "pressed, play".
        const play = screen.getByRole('button', { name: 'Putar pergantian berita' });
        expect(play).not.toHaveAttribute('aria-pressed');
        fireEvent.click(play);
        act(() => vi.advanceTimersByTime(3000));
        expect(screen.getByText('Berita satu')).toBeInTheDocument();
    });

    it('gives the footer contact links a tap target of at least 24 px', async () => {
        await mount(siteChrome());

        for (const href of ['tel:0291123', 'mailto:info@sekolah.test']) {
            expect(document.querySelector(`footer a[href="${href}"]`)).toHaveClass('min-h-6');
        }
    });

    it('loads the toaster after the page is shown', async () => {
        await mount(siteChrome());

        expect(screen.getByText('Isi halaman')).toBeInTheDocument();
        await waitFor(() => expect(document.querySelector('section[aria-label^="Notifications"]')).not.toBeNull());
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

    it('keeps a closed popup hidden on the next visit and shows a new version again', async () => {
        const popup = {
            title: 'Pengumuman',
            html: '<p>Isi popup</p>',
            image: null,
            attachment: null,
            button: null,
            frequency: 'once' as const,
            version: 7,
            preview: false,
        };
        const first = await mount(siteChrome({ popup }));
        await waitFor(() => expect(screen.getByText('Isi popup')).toBeInTheDocument());
        fireEvent.click(screen.getByRole('button', { name: 'Tutup' }));
        await waitFor(() => expect(screen.queryByText('Isi popup')).not.toBeInTheDocument());
        first.unmount();

        const again = await mount(siteChrome({ popup }));
        await act(async () => {});
        expect(screen.queryByText('Isi popup')).not.toBeInTheDocument();
        again.unmount();

        await mount(siteChrome({ popup: { ...popup, version: 8, html: '<p>Isi baru</p>' } }));
        await waitFor(() => expect(screen.getByText('Isi baru')).toBeInTheDocument());
        expect(document.cookie).not.toContain('popup');
    });

    it('shows the visitor counter only when the school sends one', async () => {
        const visitors = {
            today: '12',
            month: '3.400',
            total: '1.234.567',
            labels: { today: 'Hari ini', month: 'Bulan ini', total: 'Total' },
        };
        const counted = await mount(siteChrome({ visitors }));

        expect(screen.getByText('1.234.567')).toBeInTheDocument();
        expect(screen.getByText('Bulan ini')).toBeInTheDocument();
        counted.unmount();

        await mount(siteChrome({ visitors: null }));
        expect(screen.queryByText('Bulan ini')).not.toBeInTheDocument();
    });

    it('shows Tanya Asisten only when the page has it', async () => {
        const view = await mount(siteChrome());
        expect(screen.queryByRole('button', { name: 'Tanya Asisten' })).toBeNull();
        view.unmount();

        await mount(siteChrome(), '/baru', { asisten: asistenProps() });
        expect(screen.getByRole('button', { name: 'Tanya Asisten' })).toBeInTheDocument();
    });

    it('builds a default chrome from the shared props when no site prop is sent', async () => {
        await mount(null, '/panduan');

        expect(screen.getAllByRole('link', { name: 'Panduan' })[0]).toHaveAttribute('aria-current', 'page');
        expect(screen.getAllByRole('link', { name: 'Beranda' })[0]).toHaveAttribute('href', '/');
        expect(
            screen.getByText(`© ${new Date().getFullYear()} Sekolah Contoh. Hak cipta dilindungi.`),
        ).toBeInTheDocument();
    });

    it('offers the remembered language without redirecting, and stays on request', async () => {
        localStorage.setItem(LANGUAGE_KEY, 'ar');
        await mount(siteChrome());

        const go = await screen.findByRole('link', { name: /المتابعة باللغة العربية/ });
        expect(go).toHaveAttribute('href', '/ar/baru');

        fireEvent.click(screen.getByRole('button', { name: 'Tetap di halaman ini' }));
        await waitFor(() => expect(screen.queryByRole('link', { name: /المتابعة/ })).not.toBeInTheDocument());
        expect(localStorage.getItem(LANGUAGE_KEY)).toBe('id');
    });

    it('remembers the language chosen with the switcher', async () => {
        await mount(siteChrome());

        const link = screen.getAllByRole('link', { name: /العربية/ })[0]!;
        link.addEventListener('click', (event) => event.preventDefault());
        fireEvent.click(link);

        expect(localStorage.getItem(LANGUAGE_KEY)).toBe('ar');
    });
});
