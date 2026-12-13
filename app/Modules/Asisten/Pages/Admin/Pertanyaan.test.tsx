import { render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import type { ComponentProps } from 'react';
import { afterEach, describe, expect, it, vi } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';
import '@/components/spmb/test-dom';
import { resetPage, router, setPage } from '@/components/spmb/test-inertia';
import type { TableMeta } from '@/lib/table-query';

import Pertanyaan from './Pertanyaan';
import type { LogRow, TopQuestion } from './types';

vi.mock('@inertiajs/react', async () => ({
    ...(await import('@/components/spmb/test-inertia')),
    Link: (props: ComponentProps<'a'>) => <a {...props} />,
}));

const t = {
    Asisten: {
        logTotal: '{0} pertanyaan dalam {1} hari terakhir.',
        rangeLabel: 'Rentang waktu',
        rangeDays: '{0} hari',
        logEmptyTitle: 'Belum ada pertanyaan',
        topTitle: 'Paling sering ditanyakan',
        askedTimes: 'Ditanyakan {0} kali',
        makeQa: 'Jadikan tanya jawab',
        recentTable: 'Daftar pertanyaan terbaru',
        seeQa: 'Lihat tanya jawab',
        fieldRetention: 'Simpan selama (hari)',
        retentionInvalid: 'Isi angka {0} sampai {1}.',
        save: 'Simpan',
    },
};

const meta: TableMeta = {
    page: 1,
    perPage: 25,
    total: 2,
    lastPage: 1,
    sort: null,
    q: '',
    filters: {},
    sortable: ['waktu'],
    defaultSort: '-waktu',
    perPageOptions: [25, 50, 100],
    defaultPerPage: 25,
};

const rows: LogRow[] = [
    {
        id: 2,
        question: 'Ada asrama?',
        kind: 'none',
        when: '1 Des 2026 08.00',
        locale: 'ID',
        provider: null,
        qaUrl: null,
    },
    {
        id: 1,
        question: 'Berapa biaya?',
        kind: 'qa',
        when: '1 Des 2026 07.00',
        locale: 'ID',
        provider: null,
        qaUrl: '/admin/tanya-jawab/1/ubah',
    },
];

const top: TopQuestion[] = [
    {
        question: 'Ada asrama?',
        count: 2,
        last: '1 Des 2026',
        kinds: ['none'],
        makeQa: '/admin/tanya-jawab/tambah?pertanyaan=x',
    },
];

function show(total: number) {
    setPage({
        url: '/admin/asisten/pertanyaan',
        props: {
            ...sharedProps({ t }),
            range: 30,
            ranges: [7, 30, 90],
            total,
            tiles: [
                { key: 'qa', label: 'Dijawab dari Tanya Jawab', value: 1 },
                { key: 'open', label: 'Belum terjawab', value: 1 },
            ],
            top: total ? top : [],
            rows: { data: total ? rows : [], meta: { ...meta, total } },
            kinds: [
                { value: 'qa', label: 'Tanya Jawab' },
                { value: 'none', label: 'Tidak ditemukan' },
            ],
            retention: { retentionDays: '180' },
            limits: { retentionMin: 7, retentionMax: 730 },
            links: { retention: '/admin/asisten/pertanyaan/pengaturan' },
        },
    });
    render(<Pertanyaan />);
}

afterEach(() => {
    resetPage();
    vi.clearAllMocks();
});

describe('Asisten Pertanyaan page', () => {
    it('shows the empty state without questions', () => {
        show(0);
        expect(screen.getByText('Belum ada pertanyaan')).toBeInTheDocument();
        expect(screen.queryByRole('table')).not.toBeInTheDocument();
    });

    it('shows tiles, the range switch, the top questions and the latest questions', () => {
        show(2);
        expect(screen.getByText('2 pertanyaan dalam 30 hari terakhir.')).toBeInTheDocument();
        expect(screen.getByRole('link', { name: '30 hari' })).toHaveAttribute('aria-current', 'page');
        expect(screen.getByRole('link', { name: '7 hari' })).toHaveAttribute(
            'href',
            '/admin/asisten/pertanyaan?rentang=7',
        );
        expect(screen.getByText('Ditanyakan 2 kali')).toBeInTheDocument();
        expect(screen.getByRole('link', { name: /Jadikan tanya jawab/ })).toHaveAttribute(
            'href',
            '/admin/tanya-jawab/tambah?pertanyaan=x',
        );
        expect(screen.getAllByText('Berapa biaya?').length).toBeGreaterThan(0);
        expect(screen.getAllByRole('link', { name: 'Lihat tanya jawab' })[0]).toHaveAttribute(
            'href',
            '/admin/tanya-jawab/1/ubah',
        );
    });

    it('checks the retention days before saving', async () => {
        show(0);
        const days = screen.getByRole('textbox', { name: /Simpan selama/ });
        await userEvent.clear(days);
        await userEvent.type(days, '3');
        await userEvent.click(screen.getByRole('button', { name: /Simpan/ }));
        expect(await screen.findByText('Isi angka 7 sampai 730.')).toBeInTheDocument();

        await userEvent.clear(days);
        await userEvent.type(days, '90');
        await userEvent.click(screen.getByRole('button', { name: /Simpan/ }));
        expect(router.visit).toHaveBeenCalledWith(
            '/admin/asisten/pertanyaan/pengaturan',
            expect.objectContaining({ method: 'post', data: { retentionDays: '90' } }),
        );
    });
});
