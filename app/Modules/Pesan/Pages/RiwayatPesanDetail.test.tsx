import { render, screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';
import '@/components/spmb/test-dom';
import { resetPage, router, setPage } from '@/components/spmb/test-inertia';

import RiwayatPesanDetail from './RiwayatPesanDetail';
import type { MessageRow } from './riwayat/types';

vi.mock('@inertiajs/react', () => import('@/components/spmb/test-inertia'));

const t = {
    Pesan: {
        retry: 'Kirim ulang',
        retryFor: 'Kirim ulang pesan untuk {0}',
        retryAll: 'Kirim ulang semua yang gagal ({0})',
        retryAllTitle: 'Kirim ulang {0} pesan yang gagal?',
        retryConfirm: 'Ya, kirim ulang',
        cancelBatch: 'Batalkan pengiriman',
        cancelTitle: 'Batalkan {0} pesan yang belum terkirim?',
        cancelConfirm: 'Ya, batalkan',
        cancel: 'Batal',
        back: 'Kembali',
        backToHistory: 'Kembali ke Riwayat Pesan',
        scheduledFor: 'Dijadwalkan {0}',
        waitingUntil: 'Dicoba lagi {0}',
        sentAt: 'Terkirim {0}',
        readAt: 'Dibaca {0}',
        now: 'Langsung',
    },
    PesanStatus: {
        status: { queued: 'Menunggu dikirim', sent: 'Terkirim', read: 'Dibaca', failed: 'Gagal' },
        noProvider: { title: 'Layanan WhatsApp belum tersambung' },
    },
};

const meta = {
    page: 1,
    perPage: 25,
    total: 3,
    lastPage: 1,
    sort: 'nama',
    q: '',
    filters: {},
    sortable: ['nama', 'nomor', 'status'],
    defaultSort: 'nama',
    perPageOptions: [25, 50],
    defaultPerPage: 25,
};

const message = (id: number, name: string, status: MessageRow['status'], overrides: Partial<MessageRow> = {}) =>
    ({
        id,
        name,
        number: `27110${id}`,
        phone: '••••••••7890',
        template: 'Pesan umum',
        status,
        statusLabel: t.PesanStatus.status[status as 'queued'],
        attempts: 1,
        error: null,
        createdAt: '2 Januari 2027, 08.00 WIB',
        scheduledAt: null,
        nextAttemptAt: null,
        sentAt: null,
        deliveredAt: null,
        readAt: null,
        retryUrl: null,
        batchUrl: '/admin/pesan/riwayat/3',
        registrationUrl: `/admin/pendaftar/${id}`,
        ...overrides,
    }) satisfies MessageRow;

function props(overrides: Record<string, unknown> = {}) {
    return {
        ...sharedProps({ t }),
        batch: {
            id: 3,
            title: 'Undangan tes',
            template: 'Pesan umum',
            kind: 'manual',
            kindLabel: 'Dikirim panitia',
            by: 'Siti',
            createdAt: '2 Januari 2027, 08.00 WIB',
            scheduledAt: null,
            total: 4,
            skipped: 1,
            messages: 3,
            counts: { queued: 1, sending: 0, sent: 0, delivered: 0, read: 1, failed: 1 },
            url: '/admin/pesan/riwayat/3',
            failed: 1,
            waiting: 0,
        },
        messages: {
            data: [
                message(1, 'Ahmad Fauzi', 'failed', {
                    error: 'Nomor tidak terdaftar di WhatsApp',
                    retryUrl: '/admin/pesan/1/kirim-ulang',
                }),
                message(2, 'Budi Santoso', 'read', {
                    sentAt: '2 Januari 2027, 08.01 WIB',
                    readAt: '2 Januari 2027, 09.00 WIB',
                }),
                message(3, 'Citra Lestari', 'queued', { attempts: 2, nextAttemptAt: '2 Januari 2027, 08.20 WIB' }),
            ],
            meta,
        },
        statuses: [{ value: 'failed', label: 'Gagal' }],
        provider: { connected: true },
        links: { back: '/admin/pesan/riwayat', retryAll: '/admin/pesan/riwayat/3/kirim-ulang', cancel: null },
        ...overrides,
    };
}

beforeEach(() => router.post.mockReset());
afterEach(() => resetPage());

describe('Pesan/RiwayatPesanDetail', () => {
    it('shows each message with its state, times and error', () => {
        setPage({ props: props() });
        render(<RiwayatPesanDetail />);

        const table = screen.getByRole('table');
        const ahmad = within(table).getByRole('link', { name: 'Ahmad Fauzi' }).closest('tr')!;
        expect(within(ahmad).getByText('Gagal')).toBeInTheDocument();
        expect(within(ahmad).getByText('Nomor tidak terdaftar di WhatsApp')).toBeInTheDocument();
        expect(within(ahmad).getByText('••••••••7890')).toBeInTheDocument();

        const budi = within(table).getByRole('link', { name: 'Budi Santoso' }).closest('tr')!;
        expect(within(budi).getByText('Dibaca 2 Januari 2027, 09.00 WIB')).toBeInTheDocument();
        expect(within(budi).queryByRole('button', { name: /Kirim ulang/ })).toBeNull();

        const citra = within(table).getByRole('link', { name: 'Citra Lestari' }).closest('tr')!;
        expect(within(citra).getByText('Dicoba lagi 2 Januari 2027, 08.20 WIB')).toBeInTheDocument();

        expect(screen.getByRole('link', { name: 'Kembali ke Riwayat Pesan' })).toHaveAttribute(
            'href',
            '/admin/pesan/riwayat',
        );
        expect(screen.queryByRole('button', { name: 'Batalkan pengiriman' })).toBeNull();
    });

    it('sends one failed message again, or all of them after a confirmation', async () => {
        const u = userEvent.setup();
        setPage({ props: props() });
        render(<RiwayatPesanDetail />);

        await u.click(
            within(screen.getByRole('table')).getByRole('button', { name: 'Kirim ulang pesan untuk Ahmad Fauzi' }),
        );
        expect(router.post).toHaveBeenCalledWith('/admin/pesan/1/kirim-ulang', {}, expect.anything());

        await u.click(screen.getByRole('button', { name: 'Kirim ulang semua yang gagal (1)' }));
        const dialog = await screen.findByRole('alertdialog', { name: 'Kirim ulang 1 pesan yang gagal?' });
        await u.click(within(dialog).getByRole('button', { name: 'Ya, kirim ulang' }));
        await waitFor(() => expect(router.post).toHaveBeenCalledTimes(2));
        expect(router.post.mock.calls[1]![0]).toBe('/admin/pesan/riwayat/3/kirim-ulang');
    });

    it('cancels a scheduled send-out and warns without a provider', async () => {
        const u = userEvent.setup();
        setPage({
            props: props({
                provider: { connected: false },
                links: { back: '/admin/pesan/riwayat', retryAll: null, cancel: '/admin/pesan/riwayat/3/batalkan' },
                batch: { ...props().batch, waiting: 5, scheduledAt: '5 Januari 2027, 09.00 WIB' },
            }),
        });
        render(<RiwayatPesanDetail />);

        expect(screen.getByText('Layanan WhatsApp belum tersambung')).toBeInTheDocument();
        expect(screen.queryByRole('button', { name: /Kirim ulang semua/ })).toBeNull();

        await u.click(screen.getByRole('button', { name: 'Batalkan pengiriman' }));
        const dialog = await screen.findByRole('alertdialog', { name: 'Batalkan 5 pesan yang belum terkirim?' });
        await u.click(within(dialog).getByRole('button', { name: 'Kembali' }));
        expect(router.post).not.toHaveBeenCalled();

        await u.click(screen.getByRole('button', { name: 'Batalkan pengiriman' }));
        await u.click(within(await screen.findByRole('alertdialog')).getByRole('button', { name: 'Ya, batalkan' }));
        await waitFor(() =>
            expect(router.post).toHaveBeenCalledWith('/admin/pesan/riwayat/3/batalkan', {}, expect.anything()),
        );
    });
});
