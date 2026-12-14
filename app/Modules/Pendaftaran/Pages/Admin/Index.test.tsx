import { render, screen, within } from '@testing-library/react';
import { afterEach, describe, expect, it, vi } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';
import '@/components/spmb/test-dom';
import { resetPage, setPage } from '@/components/spmb/test-inertia';

import Index from './Index';
import { exportUrl } from './list/export-url';
import type { RegistrationRow } from './list/types';

vi.mock('@inertiajs/react', () => import('@/components/spmb/test-inertia'));

const t = {
    Pendaftar: {
        exportButton: 'Unduh Excel',
        backupForm: 'Formulir Cadangan',
        open: 'Buka data {0}',
        duplicateBadge: 'Mungkin data ganda',
        emptyTitle: 'Belum ada pendaftar',
        tableLabel: 'Daftar pendaftar',
        columns: {
            name: 'Nama',
            status: 'Pendaftaran',
            documents: 'Berkas',
            test: 'Tes',
            registeredAt: 'Waktu daftar',
        },
        filters: { test: 'Status tes', documents: 'Status berkas' },
    },
    Status: {
        applicant: { registered: 'Terdaftar' },
        documents: { pending: 'Menunggu diperiksa' },
        test: { scheduled: 'Sudah dijadwalkan' },
        method: { mandiri: 'Daftar sendiri' },
    },
};

const row: RegistrationRow = {
    id: 7,
    number: '2711007',
    name: 'Ahmad Fauzi',
    secondLine: 'NISN ••••••5678',
    className: 'Kelas Reguler',
    waveName: 'Gelombang 1',
    method: 'mandiri',
    status: 'registered',
    documentStatus: 'pending',
    testStatus: 'scheduled',
    possibleDuplicate: true,
    registeredAt: '2 Januari 2027, 08.00 WIB',
    url: '/admin/pendaftar/7',
};

const meta = {
    page: 1,
    perPage: 25,
    total: 1,
    lastPage: 1,
    sort: '-daftar',
    q: 'ahmad',
    filters: { kelas: '1' },
    sortable: ['nomor', 'nama', 'daftar'],
    defaultSort: '-daftar',
    perPageOptions: [10, 25, 50, 100],
    defaultPerPage: 25,
};

function props(overrides: Record<string, unknown> = {}) {
    return {
        ...sharedProps({ t }),
        registrations: { data: [row], meta },
        years: [{ id: 1, code: '2027/2028', isCurrent: true }],
        year: { id: 1, code: '2027/2028' },
        options: { classes: [{ value: '1', label: 'Kelas Reguler' }], waves: [] },
        show: { documents: true, test: true },
        links: { index: '/admin/pendaftar', create: '/admin/pendaftar/tambah', export: '/admin/pendaftar/unduh' },
        ...overrides,
    };
}

afterEach(() => resetPage());

describe('exportUrl', () => {
    it('keeps year, filters, search and sort but not the page', () => {
        expect(
            exportUrl(
                '/admin/pendaftar/unduh',
                '/admin/pendaftar?tahun=2&filter%5Bkelas%5D=1&q=ani&page=3&per_page=50',
            ),
        ).toBe('/admin/pendaftar/unduh?tahun=2&filter%5Bkelas%5D=1&q=ani');
        expect(exportUrl('/admin/pendaftar/unduh', '/admin/pendaftar')).toBe('/admin/pendaftar/unduh');
    });
});

describe('Pendaftaran/Admin/Index', () => {
    it('shows the row with badges, the detail link and the toolbar', () => {
        setPage({ url: '/admin/pendaftar?filter%5Bkelas%5D=1&q=ahmad', props: props() });
        render(<Index />);

        const tableRow = screen.getByRole('row', { name: /Ahmad Fauzi/ });
        expect(within(tableRow).getByRole('link', { name: 'Buka data Ahmad Fauzi' })).toHaveAttribute(
            'href',
            '/admin/pendaftar/7',
        );
        expect(within(tableRow).getByText('NISN ••••••5678')).toBeInTheDocument();
        expect(within(tableRow).getByText('Terdaftar')).toBeInTheDocument();
        expect(within(tableRow).getByText('Menunggu diperiksa')).toBeInTheDocument();
        expect(within(tableRow).getByText('Sudah dijadwalkan')).toBeInTheDocument();
        expect(within(tableRow).getByText('Mungkin data ganda')).toBeInTheDocument();
        expect(within(tableRow).getByText('Daftar sendiri')).toBeInTheDocument();

        expect(screen.getByRole('link', { name: 'Unduh Excel' })).toHaveAttribute(
            'href',
            '/admin/pendaftar/unduh?filter%5Bkelas%5D=1&q=ahmad',
        );
        expect(screen.getByRole('link', { name: 'Formulir Cadangan' })).toHaveAttribute(
            'href',
            '/admin/pendaftar/tambah',
        );
        expect(screen.getByRole('columnheader', { name: /Tes/ })).toBeInTheDocument();
    });

    it('shows each registration as a card for phones with the fields staff need most', () => {
        setPage({ url: '/admin/pendaftar', props: props() });
        render(<Index />);

        const cards = screen.getByRole('list', { name: 'Daftar pendaftar' });
        const card = within(cards).getByRole('listitem');
        expect(within(card).getByRole('link', { name: 'Buka data Ahmad Fauzi' })).toHaveAttribute(
            'href',
            '/admin/pendaftar/7',
        );
        expect(within(card).getByText('2711007')).toBeInTheDocument();
        expect(within(card).getByText('Kelas Reguler · Gelombang 1 · Daftar sendiri')).toBeInTheDocument();
        expect(within(card).getByText('Mungkin data ganda')).toBeInTheDocument();
        const areas = within(card)
            .getAllByRole('term')
            .map((term) => term.textContent);
        expect(areas).toEqual(['Pendaftaran', 'Berkas', 'Tes']);
        expect(within(card).getByText('Menunggu diperiksa')).toBeInTheDocument();
        expect(within(card).getByText('Sudah dijadwalkan')).toBeInTheDocument();
        expect(within(card).getByText('Waktu daftar: 2 Januari 2027, 08.00 WIB')).toBeInTheDocument();
    });

    it('leaves the areas of switched-off modules out of the card', () => {
        setPage({ props: props({ show: { documents: false, test: false } }) });
        render(<Index />);

        const card = within(screen.getByRole('list', { name: 'Daftar pendaftar' })).getByRole('listitem');
        expect(
            within(card)
                .getAllByRole('term')
                .map((term) => term.textContent),
        ).toEqual(['Pendaftaran']);
        expect(within(card).queryByText('Sudah dijadwalkan')).not.toBeInTheDocument();
    });

    it('hides buttons the user may not use and columns of switched-off modules', () => {
        setPage({
            props: props({
                show: { documents: false, test: false },
                links: { index: '/admin/pendaftar', create: null, export: null },
            }),
        });
        render(<Index />);

        expect(screen.queryByRole('link', { name: 'Unduh Excel' })).not.toBeInTheDocument();
        expect(screen.queryByRole('link', { name: 'Formulir Cadangan' })).not.toBeInTheDocument();
        expect(screen.queryByRole('columnheader', { name: /Tes/ })).not.toBeInTheDocument();
        expect(screen.queryByRole('columnheader', { name: /Berkas/ })).not.toBeInTheDocument();
    });

    it('shows the empty state when the year has no registrations', () => {
        setPage({
            props: props({ registrations: { data: [], meta: { ...meta, q: '', filters: {}, total: 0 } } }),
        });
        render(<Index />);

        expect(screen.getByText('Belum ada pendaftar')).toBeInTheDocument();
    });
});
