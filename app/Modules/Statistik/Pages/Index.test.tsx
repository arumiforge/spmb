import { render, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import type { ComponentProps } from 'react';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';
import '@/components/spmb/test-dom';
import { resetPage, router, setPage } from '@/components/spmb/test-inertia';

import Index from './Index';
import type { StatCard, StatistikProps, StatRow } from './statistik/types';

vi.mock('@inertiajs/react', async () => ({
    ...(await import('@/components/spmb/test-inertia')),
    Link: ({ preserveScroll: _keep, ...props }: ComponentProps<'a'> & { preserveScroll?: boolean }) => <a {...props} />,
}));

const t = {
    Statistik: {
        filterYear: 'Tahun ajaran',
        filterApply: 'Tampilkan',
        filterReset: 'Kembalikan',
        download: 'Unduh CSV',
        downloadLabel: 'Unduh CSV {0}',
        tableToggle: 'Lihat sebagai tabel',
        tableHide: 'Sembunyikan tabel',
        emptyTitle: 'Belum ada pendaftar',
        small: '< 3',
    },
};

const row = (label: string, value: number | null, text: string, extra: Partial<StatRow> = {}): StatRow => ({
    label,
    value,
    text,
    note: null,
    url: null,
    short: null,
    muted: false,
    percent: value === null ? '' : '50%',
    ...extra,
});

function card(overrides: Partial<StatCard> = {}): StatCard {
    const rows = [
        row('Kudus', 40, '40', { url: '/admin/statistik?kab=kudus' }),
        row('Jepara', null, '< 3'),
        row('Belum diisi', 5, '5', { muted: true }),
    ];

    return {
        id: 'kabupaten',
        title: 'Tempat tinggal',
        intro: null,
        chartTitle: 'Calon murid per kabupaten/kota',
        type: 'bars',
        wide: false,
        labelHeader: 'Kabupaten/kota',
        noteHeader: null,
        total: { value: 47, text: '47' },
        switch: null,
        trail: null,
        hint: null,
        rows,
        chartRows: rows,
        summary: 'Paling banyak dari Kudus (40).',
        ...overrides,
    };
}

function props(overrides: Partial<StatistikProps> = {}): Partial<StatistikProps> {
    return {
        ...sharedProps({ t }),
        title: 'Statistik pendaftar',
        description: '',
        breadcrumbs: [],
        filter: {
            year: '2027/2028',
            wave: '',
            status: 'aktif',
            years: ['2027/2028', '2026/2027'],
            waves: [{ value: '', label: 'Semua gelombang' }],
            statuses: [{ value: 'aktif', label: 'Semua kecuali dibatalkan' }],
            keep: { kab: 't:kudus' },
            filtered: false,
            description: 'Tahun ajaran 2027/2028',
        },
        tiles: [
            { key: 'total', label: 'Jumlah pendaftar', value: { value: 47, text: '47' }, note: '' },
            { key: 'online', label: 'Daftar online', value: { value: null, text: '< 3' }, note: '' },
        ],
        sections: [
            {
                id: 'asal',
                title: 'Asal calon murid',
                download: '/admin/statistik/unduh/asal?tahun=2027%2F2028',
                cards: [card()],
            },
        ],
        links: { index: '/admin/statistik' },
        ...overrides,
    };
}

beforeEach(() => router.get.mockReset());
afterEach(() => resetPage());

describe('Statistik/Index', () => {
    it('shows the tiles, the download per section and the numbers behind "Lihat sebagai tabel"', async () => {
        const user = userEvent.setup();
        setPage({ props: props() });
        render(<Index />);

        expect(screen.getByTestId('tile-total')).toHaveTextContent('47');
        expect(screen.getByTestId('tile-online')).toHaveTextContent('< 3');
        expect(screen.getByTestId('unduh-asal')).toHaveAttribute(
            'href',
            '/admin/statistik/unduh/asal?tahun=2027%2F2028',
        );
        expect(screen.getByRole('link', { name: 'Asal calon murid' })).toHaveAttribute('href', '#asal');

        // The chart's text alternative is always there; the table opens on request.
        expect(screen.getByText('Paling banyak dari Kudus (40).')).toBeInTheDocument();
        expect(screen.queryByRole('table')).not.toBeInTheDocument();
        await user.click(screen.getByRole('button', { name: 'Lihat sebagai tabel' }));

        const table = screen.getByRole('table');
        expect(within(table).getByRole('link', { name: 'Kudus' })).toHaveAttribute(
            'href',
            '/admin/statistik?kab=kudus',
        );
        const jepara = within(table).getByText('Jepara').closest('tr') as HTMLElement;
        expect(jepara).toHaveTextContent('< 3');
        expect(jepara).not.toHaveTextContent('%');
    });

    it('has no download without laporan.export', () => {
        const base = props();
        setPage({ props: props({ sections: base.sections!.map((section) => ({ ...section, download: null })) }) });
        render(<Index />);

        expect(screen.queryByTestId('unduh-asal')).not.toBeInTheDocument();
        expect(screen.queryByRole('link', { name: /Unduh CSV/ })).not.toBeInTheDocument();
    });

    it('keeps the view switches when the filters are applied', async () => {
        const user = userEvent.setup();
        setPage({ props: props() });
        render(<Index />);

        await user.click(screen.getByRole('button', { name: 'Tampilkan' }));

        expect(router.get).toHaveBeenCalledWith(
            '/admin/statistik',
            { kab: 't:kudus', tahun: '2027/2028' },
            { preserveScroll: true },
        );
    });

    it('shows the empty state while the year has no applicants', () => {
        setPage({ props: props({ sections: [] }) });
        render(<Index />);

        expect(screen.getByTestId('statistik-empty')).toHaveTextContent('Belum ada pendaftar');
        expect(screen.queryByRole('button', { name: 'Lihat sebagai tabel' })).not.toBeInTheDocument();
    });
});
