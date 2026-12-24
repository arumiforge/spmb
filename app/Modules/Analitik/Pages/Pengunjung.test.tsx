import { screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { describe, expect, it } from 'vitest';

import '@/components/spmb/test-dom';
import { renderPage, sharedProps } from '@/test/inertia';

import Pengunjung from './Pengunjung';
import type { PengunjungProps } from './pengunjung/types';

const texts = {
    AnalitikAdmin: {
        range: { days: '{0} hari', year: 'Tahun ini', from: 'Dari tanggal', until: 'Sampai tanggal' },
        tiles: { up: 'Naik {0} dibanding {1} hari sebelumnya', same: 'Sama dengan {0} hari sebelumnya' },
        chart: { title: 'Pengunjung per hari', showTable: 'Lihat sebagai tabel' },
        sections: { page: { title: 'Halaman yang paling sering dibuka' } },
        empty: { title: 'Belum ada pengunjung' },
        settings: { footer: 'Tampilkan jumlah pengunjung' },
    },
};

function props(overrides: Partial<PengunjungProps> = {}): PengunjungProps {
    return {
        ...sharedProps({ t: texts as never }),
        title: 'Pengunjung situs',
        description: '',
        url: '/admin/pengunjung',
        range: {
            key: '7',
            presets: ['7', '30', '90', 'tahun'],
            from: '2027-03-09',
            until: '2027-03-10',
            today: '2027-03-10',
            days: 2,
            fields: { from: '2027-03-09', until: '2027-03-10' },
            error: null,
        },
        recorded: true,
        empty: false,
        today: { visitors: 3, views: 5 },
        totals: { visitors: 1203, views: 2005 },
        previous: { visitors: 1000, views: 2005 },
        days: [
            { date: '2027-03-09', visitors: 1200, views: 2000 },
            { date: '2027-03-10', visitors: 3, views: 5 },
        ],
        breakdowns: [
            { key: 'page', rows: [{ label: 'Beranda', value: 15, other: false }] },
            { key: 'referrer', rows: [] },
        ],
        settings: null,
        ...overrides,
    } as PengunjungProps;
}

const show = (overrides: Partial<PengunjungProps> = {}) =>
    renderPage('Analitik/Pengunjung', Pengunjung as never, { ...props(overrides) }, '/admin/pengunjung');

describe('Analitik/Pengunjung', () => {
    it('shows the totals, the comparison and the days as a table, newest first', async () => {
        await show();

        expect(within(screen.getByTestId('tile-visitors')).getByText('1.203')).toBeInTheDocument();
        expect(screen.getByTestId('banding-visitors')).toHaveTextContent('Naik 203 dibanding 2 hari sebelumnya');
        expect(screen.getByTestId('banding-views')).toHaveTextContent('Sama dengan 2 hari sebelumnya');
        expect(screen.getByRole('link', { name: '7 hari' })).toHaveAttribute('aria-current', 'true');

        const card = screen.getByTestId('pengunjung-grafik');
        await userEvent.click(within(card).getByRole('button', { name: 'Lihat sebagai tabel' }));
        const rows = within(card).getAllByRole('row');
        expect(rows[1]).toHaveTextContent('10 Mar 2027');
        expect(rows[2]).toHaveTextContent('9 Mar 2027');
        expect(screen.queryByTestId('pengunjung-pengaturan')).not.toBeInTheDocument();
    });

    it('explains a refused range next to the dates that were typed', async () => {
        const range = { ...props().range, key: '30', fields: { from: '2027-03-08', until: '2027-03-01' } };
        await show({ range: { ...range, error: 'Tanggal awal harus sebelum tanggal akhir.' }, previous: null });

        expect(screen.getByRole('alert')).toHaveTextContent('Tanggal awal harus sebelum');
        expect(screen.getByLabelText('Dari tanggal')).toHaveValue('2027-03-08');
        expect(screen.getByRole('link', { name: '30 hari' })).not.toHaveAttribute('aria-current');
        expect(screen.queryByTestId('banding-visitors')).not.toBeInTheDocument();
    });

    it('shows a friendly empty page and the switch for who may change it', async () => {
        await show({
            recorded: false,
            empty: true,
            breakdowns: [],
            settings: {
                fields: [
                    {
                        name: 'footer_counter',
                        key: 'analytics.footer_counter',
                        label: 'Penghitung',
                        type: 'boolean',
                        readOnly: false,
                        filled: false,
                        choices: [],
                    },
                ],
                values: { footer_counter: true },
                action: '/admin/pengunjung/pengaturan',
            },
        });

        expect(screen.getByText('Belum ada pengunjung')).toBeInTheDocument();
        expect(screen.queryByTestId('tile-visitors')).not.toBeInTheDocument();
        expect(screen.getByRole('switch', { name: /Tampilkan jumlah pengunjung/ })).toBeChecked();
    });
});
