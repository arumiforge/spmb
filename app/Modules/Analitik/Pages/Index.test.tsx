import { render, screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import type { ComponentProps } from 'react';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';
import '@/components/spmb/test-dom';
import { resetPage, router, setPage } from '@/components/spmb/test-inertia';

import Index, { type AnalitikProps } from './Index';

vi.mock('@inertiajs/react', async () => ({
    ...(await import('@/components/spmb/test-inertia')),
    Link: ({ preserveScroll: _keep, ...props }: ComponentProps<'a'> & { preserveScroll?: boolean }) => <a {...props} />,
}));

const t = {
    Analitik: {
        tableToggle: 'Lihat sebagai tabel',
        tableHide: 'Sembunyikan tabel',
        retentionRange: 'Isi angka {0} sampai {1}.',
        save: 'Simpan pengaturan',
        retentionDays: 'Simpan data per halaman selama (hari)',
        showInFooter: 'Tampilkan jumlah pengunjung di bagian bawah website',
    },
};

const total = (visitors: number) => ({ visitors, views: visitors * 3 });

function props(overrides: Partial<AnalitikProps> = {}): Partial<AnalitikProps> {
    return {
        ...sharedProps({ t }),
        title: 'Pengunjung',
        description: '',
        breadcrumbs: [],
        today: '13 Desember 2026',
        totals: { today: total(5), yesterday: total(7), week: total(30), month: total(90), total: total(1200) },
        daily: [
            { date: '2026-12-12', label: '12 Desember 2026', visitors: 7, views: 21 },
            { date: '2026-12-13', label: '13 Desember 2026', visitors: 5, views: 15 },
        ],
        range: 7,
        ranges: [
            { days: 7, label: '7 hari', url: '/admin/pengunjung?rentang=7', active: true },
            { days: 30, label: '30 hari', url: '/admin/pengunjung?rentang=30', active: false },
        ],
        chartSummary: 'Rata-rata 6 pengunjung per hari.',
        pages: [{ path: '/daftar', name: 'Formulir pendaftaran', views: 40 }],
        canSettings: true,
        settings: { showInFooter: false, retentionDays: 400 },
        limits: { retentionMin: 30, retentionMax: 3650 },
        links: { action: '/admin/pengunjung/pengaturan' },
        ...overrides,
    };
}

beforeEach(() => router.visit.mockReset());
afterEach(() => resetPage());

describe('Analitik/Index', () => {
    it('shows totals, the range switch, the daily table (newest first) and the top pages', async () => {
        const user = userEvent.setup();
        setPage({ props: props() });
        render(<Index />);

        expect(screen.getByTestId('tile-total')).toHaveTextContent('1.200');
        expect(screen.getByRole('link', { name: '30 hari' })).toHaveAttribute('href', '/admin/pengunjung?rentang=30');
        expect(screen.getByText('Rata-rata 6 pengunjung per hari.')).toBeInTheDocument();
        expect(within(screen.getByTestId('pengunjung-halaman')).getByText('Formulir pendaftaran')).toBeInTheDocument();

        await user.click(screen.getByRole('button', { name: 'Lihat sebagai tabel' }));
        const rows = within(screen.getByTestId('pengunjung-grafik')).getAllByRole('row');
        expect(rows[1]).toHaveTextContent('13 Desember 2026');
        expect(rows[2]).toHaveTextContent('12 Desember 2026');
    });

    it('saves the settings for pengaturan.sekolah', async () => {
        const user = userEvent.setup();
        setPage({ props: props() });
        render(<Index />);

        await user.click(screen.getByRole('switch', { name: /Tampilkan jumlah pengunjung/ }));
        const days = screen.getByRole('spinbutton', { name: /Simpan data per halaman/ });
        await user.clear(days);
        await user.type(days, '10');
        await user.click(screen.getByRole('button', { name: 'Simpan pengaturan' }));
        expect(await screen.findByText('Isi angka 30 sampai 3650.')).toBeInTheDocument();
        expect(router.visit).not.toHaveBeenCalled();

        await user.clear(days);
        await user.type(days, '90');
        await user.click(screen.getByRole('button', { name: 'Simpan pengaturan' }));
        await waitFor(() => expect(router.visit).toHaveBeenCalledTimes(1));
        const [url, options] = router.visit.mock.calls[0] as unknown as [string, Record<string, unknown>];
        expect(url).toBe('/admin/pengunjung/pengaturan');
        expect(options).toMatchObject({ data: { showInFooter: true, retentionDays: '90' } });
    });

    it('is read only without pengaturan.sekolah (Pimpinan)', () => {
        setPage({ props: props({ canSettings: false, settings: null, links: { action: null } }) });
        render(<Index />);

        expect(screen.queryByTestId('pengunjung-pengaturan')).not.toBeInTheDocument();
        expect(screen.queryByRole('button', { name: 'Simpan pengaturan' })).not.toBeInTheDocument();
        expect(screen.getByTestId('pengunjung-grafik')).toBeInTheDocument();
    });

    it('explains an empty page', () => {
        const zero = { visitors: 0, views: 0 };
        setPage({
            props: props({
                totals: { today: zero, yesterday: zero, week: zero, month: zero, total: zero },
                daily: [],
                pages: [],
            }),
        });
        render(<Index />);

        expect(screen.getByTestId('pengunjung-empty')).toBeInTheDocument();
        expect(screen.queryByTestId('pengunjung-grafik')).not.toBeInTheDocument();
    });
});
