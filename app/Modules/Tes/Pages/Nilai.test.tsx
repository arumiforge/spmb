import { render, screen, within } from '@testing-library/react';
import { afterEach, describe, expect, it, vi } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';
import '@/components/spmb/test-dom';
import { resetPage, setPage } from '@/components/spmb/test-inertia';

import Nilai from './Nilai';
import { tNilai } from './nilai/test-fixtures';
import type { ScoreSessionRow } from './nilai/types';

vi.mock('@inertiajs/react', () => import('@/components/spmb/test-inertia'));

const row = (overrides: Partial<ScoreSessionRow> = {}): ScoreSessionRow => ({
    id: 7,
    date: '2027-06-12',
    day: 'Sabtu, 12 Juni 2027',
    today: true,
    time: '07.30–09.30 WIB',
    label: 'Sesi 1',
    room: 'Ruang Mawar',
    seated: 20,
    present: 18,
    complete: 5,
    statuses: { draft: 3, approved: 2, published: 0 },
    url: '/admin/tes/nilai/sesi/7',
    ...overrides,
});

const meta = {
    page: 1,
    perPage: 25,
    total: 2,
    lastPage: 1,
    sort: '',
    q: '',
    filters: {},
    sortable: ['tanggal'],
    defaultSort: '',
    perPageOptions: [10, 25, 50, 100],
    defaultPerPage: 25,
};

function show(overrides: Record<string, unknown> = {}) {
    setPage({
        url: '/admin/tes/nilai',
        props: {
            ...sharedProps({ t: tNilai }),
            sessions: {
                data: [
                    row(),
                    row({
                        id: 8,
                        today: false,
                        day: 'Senin, 14 Juni 2027',
                        label: '',
                        present: 0,
                        complete: 0,
                        statuses: { draft: 0, approved: 0, published: 0 },
                        url: '/admin/tes/nilai/sesi/8',
                    }),
                ],
                meta,
            },
            hasAny: true,
            hasComponents: true,
            components: 5,
            options: { dates: [], rooms: [{ value: '1', label: 'Ruang Mawar' }] },
            links: { components: '/admin/pengaturan/nilai' },
            ...overrides,
        },
    });
    render(<Nilai />);
}

afterEach(() => {
    resetPage();
    vi.clearAllMocks();
});

describe('Nilai page', () => {
    it('lists sessions with today marked, counts and score states', () => {
        show();
        const rows = screen.getAllByRole('row');

        expect(within(rows[1]!).getByText('Hari ini')).toBeInTheDocument();
        expect(within(rows[1]!).getByText('20 peserta · 18 hadir')).toBeInTheDocument();
        expect(within(rows[1]!).getByText('5 dari 18 lengkap')).toBeInTheDocument();
        expect(within(rows[1]!).getByText('Draf')).toHaveAttribute('data-tone', 'neutral');
        expect(within(rows[1]!).getByText('Disetujui')).toBeInTheDocument();
        expect(within(rows[1]!).getByRole('link', { name: /Isi nilai: Sesi 1/ })).toHaveAttribute(
            'href',
            '/admin/tes/nilai/sesi/7',
        );
        expect(within(rows[2]!).getByText('Belum ada nilai')).toBeInTheDocument();
    });

    it('shows each session as a card for phones', () => {
        show();
        const cards = within(screen.getByRole('list', { name: 'Isi Nilai' })).getAllByRole('listitem');

        expect(cards).toHaveLength(2);
        expect(within(cards[0]!).getByText('07.30–09.30 WIB · Sesi 1 · Ruang Mawar')).toBeInTheDocument();
        expect(within(cards[1]!).getByRole('link', { name: /Isi nilai/ })).toHaveAttribute(
            'href',
            '/admin/tes/nilai/sesi/8',
        );
    });

    it('sends staff to the components when none are set', () => {
        show({ hasComponents: false });
        expect(screen.getByText('Komponen nilai belum diatur')).toBeInTheDocument();
        expect(screen.getByRole('link', { name: /Atur komponen nilai/ })).toHaveAttribute(
            'href',
            '/admin/pengaturan/nilai',
        );
    });

    it('hides the settings link from staff who may not change components', () => {
        show({ hasComponents: false, links: { components: null } });
        expect(screen.queryByRole('link', { name: /Atur komponen nilai/ })).toBeNull();
    });

    it('shows the empty state without sessions', () => {
        show({ sessions: { data: [], meta: { ...meta, total: 0 } }, hasAny: false });
        expect(screen.getByText('Belum ada sesi tes')).toBeInTheDocument();
    });
});
