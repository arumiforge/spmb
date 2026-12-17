import { render, screen, within } from '@testing-library/react';
import { afterEach, describe, expect, it, vi } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';
import '@/components/spmb/test-dom';
import { resetPage, setPage } from '@/components/spmb/test-inertia';

import RiwayatPesan from './RiwayatPesan';
import type { BatchRow } from './riwayat/types';

vi.mock('@inertiajs/react', () => import('@/components/spmb/test-inertia'));

const t = {
    Pesan: {
        title: 'Kirim Pesan',
        open: 'Lihat',
        openFor: 'Lihat pengiriman {0}',
        now: 'Langsung',
        recipientsCount: '{0} pesan',
        skippedCount: '{0} dilewati',
        historyEmpty: 'Belum ada pesan yang dikirim',
        scheduledFor: 'Dijadwalkan {0}',
    },
    PesanStatus: { status: { queued: 'Menunggu dikirim', sent: 'Terkirim', failed: 'Gagal' } },
};

const meta = {
    page: 1,
    perPage: 25,
    total: 2,
    lastPage: 1,
    sort: '-dibuat',
    q: '',
    filters: {},
    sortable: ['dibuat', 'jadwal'],
    defaultSort: '-dibuat',
    perPageOptions: [25, 50],
    defaultPerPage: 25,
};

const counts = { queued: 0, sending: 0, sent: 0, delivered: 0, read: 0, failed: 0 };

const batch = (id: number, overrides: Partial<BatchRow> = {}): BatchRow => ({
    id,
    title: `Pengiriman ${id}`,
    template: 'Pesan umum',
    kind: 'manual',
    kindLabel: 'Dikirim panitia',
    by: 'Siti',
    createdAt: '2 Januari 2027, 08.00 WIB',
    scheduledAt: null,
    total: 3,
    skipped: 1,
    messages: 2,
    counts: { ...counts, sent: 1, failed: 1 },
    url: `/admin/pesan/riwayat/${id}`,
    ...overrides,
});

function props(rows: BatchRow[]) {
    return {
        ...sharedProps({ t }),
        batches: { data: rows, meta: { ...meta, total: rows.length } },
        kinds: [
            { value: 'manual', label: 'Dikirim panitia' },
            { value: 'event', label: 'Otomatis' },
        ],
        links: { send: '/admin/pesan' },
    };
}

afterEach(() => resetPage());

describe('Pesan/RiwayatPesan', () => {
    it('lists send-outs with their counts per state', () => {
        setPage({
            props: props([
                batch(1),
                batch(2, {
                    kind: 'event',
                    kindLabel: 'Otomatis',
                    by: 'Otomatis oleh sistem',
                    scheduledAt: '5 Januari 2027, 09.00 WIB',
                    skipped: 0,
                    counts: { ...counts, queued: 4 },
                }),
            ]),
        });
        render(<RiwayatPesan />);

        const table = screen.getByRole('table');
        const first = within(table).getByRole('link', { name: 'Pengiriman 1' }).closest('tr')!;
        expect(within(first).getByText('2 pesan')).toBeInTheDocument();
        expect(within(first).getByText(/1 dilewati/)).toBeInTheDocument();
        expect(within(first).getByText('Terkirim 1')).toBeInTheDocument();
        expect(within(first).getByText('Gagal 1')).toBeInTheDocument();
        expect(within(first).getByText('Langsung')).toBeInTheDocument();

        const second = within(table).getByRole('link', { name: 'Pengiriman 2' }).closest('tr')!;
        expect(within(second).getByText('Menunggu dikirim 4')).toBeInTheDocument();
        expect(within(second).getByText('5 Januari 2027, 09.00 WIB')).toBeInTheDocument();
        expect(within(second).getByRole('link', { name: 'Lihat pengiriman Pengiriman 2' })).toHaveAttribute(
            'href',
            '/admin/pesan/riwayat/2',
        );
        expect(screen.getAllByRole('link', { name: 'Kirim Pesan' })[0]).toHaveAttribute('href', '/admin/pesan');
    });

    it('shows the empty state', () => {
        setPage({ props: props([]) });
        render(<RiwayatPesan />);

        expect(screen.getAllByText('Belum ada pesan yang dikirim').length).toBeGreaterThan(0);
    });
});
