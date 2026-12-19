import { router } from '@inertiajs/react';
import { screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, describe, expect, it, vi } from 'vitest';

import { makeT } from '@/lib/i18n';
import { renderPage, sharedProps } from '@/test/inertia';

import Index from './Index';
import { chartSummary } from './statistik/summary';
import type { StatistikProps } from './statistik/types';

/** The lines of lang/id/Statistik.php the tests read (fictional data only, D-165). */
const translations = {
    Statistik: {
        filter: {
            label: 'Pilih data',
            year: 'Tahun ajaran',
            apply: 'Tampilkan',
            showing: 'Menampilkan tahun ajaran {0}.',
        },
        tiles: { label: 'Ringkasan', total: 'Semua pendaftar', cancelled: 'Dibatalkan' },
        sections: {
            wave: { title: 'Per gelombang', intro: 'Tanpa yang dibatalkan.', header: 'Gelombang' },
            originSchool: { title: 'Sekolah asal', intro: 'Dari mana.', header: 'Sekolah asal' },
        },
        count: 'Jumlah',
        small: 'kurang dari 3',
        chart: {
            summary: '{0}. Terbanyak: {1} ({2}).',
            summaryNone: '{0}: belum ada data.',
            top: 'Grafik menampilkan {0} kelompok terbanyak.',
            showTable: 'Lihat sebagai tabel',
            hideTable: 'Sembunyikan tabel',
        },
        download: 'Unduh CSV',
        downloadLabel: 'Unduh tabel {0} sebagai CSV',
        empty: { title: 'Belum ada pendaftar', description: 'Pilih tahun lain.' },
        noYear: { title: 'Belum ada tahun ajaran', description: 'Atur di Pengaturan.' },
    },
};

function props(overrides: Partial<StatistikProps> = {}): StatistikProps {
    return {
        url: '/admin/statistik',
        years: [
            { value: '2', label: 'Tahun Ajaran 2031/2032' },
            { value: '1', label: 'Tahun Ajaran 2030/2031' },
        ],
        year: { id: '2', name: 'Tahun Ajaran 2031/2032' },
        empty: false,
        tiles: [
            { key: 'total', value: 1250 },
            { key: 'cancelled', value: '< 3' },
        ],
        sections: [
            {
                slug: 'gelombang',
                key: 'wave',
                rows: [
                    { label: 'Gelombang 1', value: 12, other: false },
                    { label: 'Gelombang 2', value: '< 3', other: false },
                ],
                downloadUrl: '/admin/statistik/unduh/gelombang?tahun=2',
            },
            {
                slug: 'sekolah-asal',
                key: 'originSchool',
                rows: Array.from({ length: 12 }, (_, index) => ({
                    label: `SD Contoh ${index + 1}`,
                    value: 20 - index,
                    other: false,
                })),
                downloadUrl: null,
            },
        ],
        canDownload: true,
        ...overrides,
    };
}

function show(overrides: Partial<StatistikProps> = {}) {
    return renderPage('Statistik/Index', Index as never, {
        ...sharedProps({ t: translations }),
        ...props(overrides),
    });
}

describe('Statistik page', () => {
    afterEach(() => vi.restoreAllMocks());

    it('shows the tiles with the hidden count as text', async () => {
        await show();

        expect(screen.getByTestId('tile-total')).toHaveTextContent('1.250');
        expect(screen.getByTestId('tile-cancelled')).toHaveTextContent('< 3');
        expect(screen.getByText('Menampilkan tahun ajaran Tahun Ajaran 2031/2032.')).toBeInTheDocument();
    });

    it('opens and closes the table of a chart', async () => {
        const user = userEvent.setup();
        await show();
        const section = screen.getByTestId('statistik-gelombang');

        await user.click(within(section).getByRole('button', { name: 'Lihat sebagai tabel' }));

        const table = within(section).getByRole('table');
        expect(within(table).getByRole('columnheader', { name: 'Jumlah' })).toBeInTheDocument();
        expect(within(table).getByRole('row', { name: 'Gelombang 2 < 3' })).toBeInTheDocument();
        expect(within(section).getByRole('button', { name: 'Sembunyikan tabel' })).toBeInTheDocument();
    });

    it('links the CSV only where the server sent a download address', async () => {
        await show();

        expect(screen.getByTestId('unduh-gelombang')).toHaveAttribute(
            'href',
            '/admin/statistik/unduh/gelombang?tahun=2',
        );
        expect(screen.queryByTestId('unduh-sekolah-asal')).not.toBeInTheDocument();
        expect(screen.getByText('Grafik menampilkan 10 kelompok terbanyak.')).toBeInTheDocument();
    });

    it('asks for the chosen year with "Tampilkan"', async () => {
        const user = userEvent.setup();
        const get = vi.spyOn(router, 'get').mockImplementation(() => undefined);
        await show();

        await user.selectOptions(screen.getByLabelText('Tahun ajaran'), '1');
        await user.click(within(screen.getByTestId('statistik-filter')).getByRole('button', { name: 'Tampilkan' }));

        expect(get).toHaveBeenCalledWith('/admin/statistik', { tahun: '1' }, { preserveScroll: true });
    });

    it('shows the empty state when the year has no registrations', async () => {
        await show({ empty: true, sections: [] });

        expect(screen.getByTestId('statistik-empty')).toHaveTextContent('Belum ada pendaftar');
    });

    it('shows the no-year state before any academic year exists', async () => {
        await show({ year: null, years: [], empty: true, sections: [] });

        expect(screen.getByTestId('statistik-empty')).toHaveTextContent('Belum ada tahun ajaran');
        expect(screen.queryByTestId('tile-total')).not.toBeInTheDocument();
    });

    it('never names a hidden count as the largest group', () => {
        const t = makeT(translations);
        const format = (value: number | string) => String(value);

        expect(
            chartSummary(
                'Per gelombang',
                [
                    { label: 'A', value: '< 3', other: false },
                    { label: 'B', value: 4, other: false },
                ],
                format,
                t,
            ),
        ).toBe('Per gelombang. Terbanyak: B (4).');
        expect(chartSummary('Per gelombang', [{ label: 'A', value: '< 3', other: false }], format, t)).toBe(
            'Per gelombang: belum ada data.',
        );
    });
});
