import { render, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { beforeEach, describe, expect, it, vi } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';

import AdminLayout from './AdminLayout';

const page = vi.hoisted(() => ({ props: {} as Record<string, unknown> }));
const post = vi.hoisted(() => vi.fn());

vi.mock('@inertiajs/react', () => ({
    usePage: () => ({ props: page.props, flash: {} }),
    Head: () => null,
    router: { post },
}));

function setWidth(width: number) {
    Object.defineProperty(window, 'innerWidth', { configurable: true, value: width });
    window.matchMedia = vi.fn().mockImplementation((query: string) => ({
        matches: width < 768,
        media: query,
        addEventListener: vi.fn(),
        removeEventListener: vi.fn(),
    }));
}

describe('AdminLayout', () => {
    beforeEach(() => {
        localStorage.clear();
        document.documentElement.classList.remove('dark');
        setWidth(1280);
        page.props = {
            ...sharedProps({
                menu: [
                    { label: '', items: [{ label: 'Dasbor', url: '/admin', icon: 'chart', active: false }] },
                    {
                        label: 'Pendaftaran',
                        items: [
                            { label: 'Pendaftar', url: '/admin/pendaftar', icon: 'users', active: true },
                            { label: 'Kartu', url: '/admin/kartu', icon: 'unknown-icon', active: false },
                        ],
                    },
                ],
            }),
            title: 'Pendaftar',
            breadcrumbs: [{ label: 'Dasbor', url: '/admin' }, { label: 'Pendaftar' }],
        };
    });

    it('renders the menu groups with the active item', () => {
        render(<AdminLayout>isi</AdminLayout>);

        const nav = screen.getByRole('navigation', { name: 'Menu utama' });
        expect(within(nav).getByText('Pendaftaran')).toBeInTheDocument();
        expect(within(nav).queryByText('', { selector: '[data-sidebar=group-label]' })).toBeNull();
        expect(nav.querySelectorAll('[data-sidebar=group-label]')).toHaveLength(1);

        const active = within(nav).getByRole('link', { name: 'Pendaftar' });
        expect(active).toHaveAttribute('aria-current', 'page');
        expect(active).toHaveAttribute('data-active', 'true');
        expect(within(nav).getByRole('link', { name: 'Kartu' })).not.toHaveAttribute('aria-current');
        expect(within(nav).getByRole('link', { name: 'Kartu' }).querySelector('svg')).toHaveAttribute(
            'data-icon',
            'dashboard-square-01',
        );
        expect(screen.getByText('Contoh')).toBeInTheDocument();
    });

    it('shows breadcrumbs with the last one as the current page and the title', () => {
        render(<AdminLayout>isi</AdminLayout>);

        const crumbs = screen.getByRole('navigation', { name: 'Lokasi halaman' });
        expect(within(crumbs).getByRole('link', { name: 'Dasbor' })).toHaveAttribute('href', '/admin');
        expect(within(crumbs).getByText('Pendaftar')).toHaveAttribute('aria-current', 'page');
        expect(screen.getByRole('heading', { level: 1, name: 'Pendaftar' })).toBeInTheDocument();
        expect(screen.getByText('isi')).toBeInTheDocument();
    });

    it('switches the theme and remembers it in this browser', async () => {
        render(<AdminLayout>isi</AdminLayout>);

        await userEvent.click(screen.getByRole('button', { name: 'Tampilan gelap' }));
        expect(document.documentElement).toHaveClass('dark');
        expect(localStorage.getItem('spmb-theme')).toBe('dark');

        await userEvent.click(screen.getByRole('button', { name: 'Tampilan terang' }));
        expect(document.documentElement).not.toHaveClass('dark');
        expect(localStorage.getItem('spmb-theme')).toBe('light');
    });

    it('opens the menu as a sheet on phones', async () => {
        setWidth(360);
        render(<AdminLayout>isi</AdminLayout>);

        expect(screen.queryByRole('navigation', { name: 'Menu utama' })).toBeNull();
        await userEvent.click(screen.getByRole('button', { name: 'Buka atau tutup menu' }));

        const sheet = await screen.findByRole('dialog');
        expect(within(sheet).getByRole('link', { name: 'Pendaftar' })).toBeInTheDocument();
    });

    it('has an account menu that signs out with a POST', async () => {
        render(<AdminLayout>isi</AdminLayout>);

        await userEvent.click(screen.getByRole('button', { name: /Menu akun/ }));
        await userEvent.click(await screen.findByRole('menuitem', { name: 'Keluar' }));
        expect(post).toHaveBeenCalledWith('/keluar');

        await userEvent.click(screen.getByRole('button', { name: /Menu akun/ }));
        expect(screen.getByRole('menuitem', { name: 'Ganti kata sandi' })).toHaveAttribute(
            'href',
            '/profil/kata-sandi',
        );
        expect(screen.getByText('Panitia')).toBeInTheDocument();
    });

    // R9 subscription banner (D-232)
    it('shows no subscription banner while the school is paid up', () => {
        render(<AdminLayout>isi</AdminLayout>);

        expect(screen.queryByTestId('subscription-banner')).toBeNull();
    });

    it('shows the subscription banner with the link to pay for the Super Admin', () => {
        page.props = {
            ...page.props,
            subscriptionBanner: {
                state: 'read_only',
                endsOn: '2027-01-31',
                title: 'Data hanya bisa dilihat',
                message: 'Masa langganan sekolah berakhir pada 31 Januari 2027.',
                actionLabel: 'Buka halaman Langganan',
                actionUrl: '/langganan',
            },
        };
        render(<AdminLayout>isi</AdminLayout>);

        const banner = screen.getByTestId('subscription-banner');
        expect(banner).toHaveAttribute('data-state', 'read_only');
        expect(within(banner).getByText(/31 Januari 2027/)).toBeInTheDocument();
        expect(within(banner).getByRole('link', { name: 'Buka halaman Langganan' })).toHaveAttribute(
            'href',
            '/langganan',
        );
    });

    it('shows the grace banner without a link for other staff', () => {
        page.props = {
            ...page.props,
            subscriptionBanner: {
                state: 'grace',
                endsOn: '2027-01-31',
                title: 'Masa langganan sudah habis',
                message: 'Minta Super Admin sekolah untuk memperpanjang langganan.',
                actionLabel: null,
                actionUrl: null,
            },
        };
        render(<AdminLayout>isi</AdminLayout>);

        const banner = screen.getByTestId('subscription-banner');
        expect(within(banner).getByText('Masa langganan sudah habis.')).toBeInTheDocument();
        expect(within(banner).queryByRole('link')).toBeNull();
    });
    // R9 subscription banner end
});
