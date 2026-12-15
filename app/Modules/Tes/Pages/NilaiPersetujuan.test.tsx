import { render, screen, within } from '@testing-library/react';
import { afterEach, describe, expect, it, vi } from 'vitest';

import '@/components/spmb/test-dom';
import { resetPage, setPage } from '@/components/spmb/test-inertia';

import NilaiPersetujuan from './NilaiPersetujuan';
import type { ApprovalSessionRow, NilaiPersetujuanProps } from './persetujuan/types';

vi.mock('@inertiajs/react', () => import('@/components/spmb/test-inertia'));

const t = {
    TesNilaiPersetujuan: {
        open: 'Periksa nilai',
        openFor: 'Periksa nilai {0}',
        completeOf: '{0} dari {1}',
        countDraft: '{0} draf',
        countApproved: '{0} disetujui',
        countPublished: '{0} diumumkan',
        noComponents: 'Belum ada bagian tes yang aktif.',
        toComponents: 'Atur bagian tes',
    },
};

const session = (overrides: Partial<ApprovalSessionRow> = {}): ApprovalSessionRow => ({
    id: 7,
    date: '2027-06-12',
    day: 'Sabtu, 12 Juni 2027',
    time: '07.30–09.30 WIB',
    label: 'Sesi 1',
    room: 'Ruang 1',
    seated: 20,
    complete: 18,
    counts: { draft: 30, approved: 6, published: 0 },
    url: '/admin/tes/nilai/persetujuan/sesi/7',
    ...overrides,
});

const meta = {
    page: 1,
    perPage: 25,
    total: 1,
    lastPage: 1,
    sort: 'tanggal',
    q: '',
    filters: {},
    sortable: ['tanggal'],
    defaultSort: 'tanggal',
    perPageOptions: [25, 50, 100],
    defaultPerPage: 25,
};

const show = (props: Partial<NilaiPersetujuanProps> = {}) =>
    setPage({
        url: '/admin/tes/nilai/persetujuan',
        props: {
            t,
            sessions: { data: [session()], meta },
            componentCount: 2,
            options: { dates: [{ value: '2027-06-12', label: 'Sabtu, 12 Juni 2027' }], rooms: [] },
            links: { components: '/admin/pengaturan/nilai' },
            ...props,
        } as never,
    });

afterEach(() => resetPage());

describe('Tes/NilaiPersetujuan', () => {
    it('lists the sessions with their counts and a link to check them', () => {
        show();
        render(<NilaiPersetujuan />);

        expect(screen.getAllByText('18 dari 20').length).toBeGreaterThan(0);
        expect(screen.getAllByText('30 draf').length).toBeGreaterThan(0);
        expect(screen.getAllByText('6 disetujui').length).toBeGreaterThan(0);
        expect(screen.queryByText('0 diumumkan')).not.toBeInTheDocument();
        const links = screen.getAllByRole('link', { name: /Periksa nilai/ });
        expect(links[0]).toHaveAttribute('href', '/admin/tes/nilai/persetujuan/sesi/7');
    });

    it('points to the component settings when no component is active', () => {
        show({ componentCount: 0 });
        render(<NilaiPersetujuan />);

        const notice = screen.getByText('Belum ada bagian tes yang aktif.').closest('div')!;
        expect(within(notice.parentElement!).getByRole('link', { name: 'Atur bagian tes' })).toHaveAttribute(
            'href',
            '/admin/pengaturan/nilai',
        );
    });
});
