import { router } from '@inertiajs/react';
import { fireEvent, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, describe, expect, it, vi } from 'vitest';

import type { TableResult } from '@/lib/table-query';
import { renderPage, sharedProps } from '@/test/inertia';

import Index from './Index';
import Pendaftaran from './Pendaftaran';
import type { ChangeRow, HistoryRow, OpenedEntry } from './types';

/** The lines of lang/id/Riwayat.php the tests read (fictional data only, D-165). */
const t = {
    Riwayat: {
        filters: { from: 'Dari tanggal', until: 'Sampai tanggal' },
        changes: { open: 'Lihat', openLabel: 'Lihat catatan {subject}, {at}' },
        detail: {
            by: 'Oleh {name}, {at}',
            hidden: 'disembunyikan',
            empty: 'Belum diisi',
            leftOut: 'Tidak ditampilkan.',
        },
        history: {
            openLabel: 'Buka data {name}',
            change: '{from} menjadi {to}',
            reason: 'Alasan: {reason}',
            deleted: 'Sudah dihapus',
        },
    },
};

function result<T>(data: T[]): TableResult<T> {
    return {
        data,
        meta: {
            page: 1,
            perPage: 25,
            total: data.length,
            lastPage: 1,
            sort: null,
            q: '',
            filters: {},
            sortable: [],
            defaultSort: null,
            perPageOptions: [25, 50],
            defaultPerPage: 25,
        },
    };
}

const row: ChangeRow = {
    id: 7,
    at: '2 Februari 2027, 09.00',
    actor: 'Bu Contoh',
    event: 'updated',
    eventLabel: 'Diubah',
    kind: 'Akun petugas',
    subject: 'Pak Contoh',
    summary: 'Nama, Kata sandi',
};

const opened: OpenedEntry = {
    ...row,
    leftOut: false,
    registrationUrl: null,
    changes: [
        { label: 'Nama', before: { lines: [], hidden: false }, after: { lines: ['Pak Contoh'], hidden: false } },
        { label: 'Kata sandi', before: { lines: [], hidden: true }, after: { lines: [], hidden: true } },
    ],
};

const step: HistoryRow = {
    id: 1,
    at: '2 Februari 2027, 09.00',
    number: 'TEST-1',
    name: 'Murid Contoh',
    deleted: false,
    url: '/admin/pendaftar/1?tab=riwayat',
    area: 'Pindah kelas',
    from: 'Satu',
    to: 'Dua',
    reason: 'Permintaan',
    actor: 'Bu Contoh',
};

const changes = (entry: OpenedEntry | null) => ({
    ...sharedProps(),
    t,
    entries: result([row]),
    options: { staff: [], events: [], kinds: [] },
    opened: entry,
});

afterEach(() => vi.restoreAllMocks());

describe('Riwayat perubahan', () => {
    it('opens one record with a partial reload', async () => {
        const get = vi.spyOn(router, 'get').mockImplementation(() => undefined);
        await renderPage('Riwayat/Index', Index, changes(null));

        await userEvent.click(screen.getAllByRole('button', { name: /^Lihat catatan Pak Contoh/ })[0]!);

        expect(get.mock.calls[0]?.[0]).toContain('catatan=7');
        expect(get.mock.calls[0]?.[2]).toMatchObject({ only: ['opened'], preserveState: true });
    });

    it('shows values before and after, empty and hidden ones in words', async () => {
        await renderPage('Riwayat/Index', Index, changes(opened));
        const sheet = within(screen.getByRole('dialog'));

        expect(sheet.getByText('Oleh Bu Contoh, 2 Februari 2027, 09.00')).toBeInTheDocument();
        expect(sheet.getByText('Belum diisi')).toBeInTheDocument();
        expect(sheet.getAllByText('disembunyikan')).toHaveLength(2);
    });

    it('says when the details are left out', async () => {
        await renderPage('Riwayat/Index', Index, changes({ ...opened, changes: [], leftOut: true }));

        expect(screen.getByText('Tidak ditampilkan.')).toBeInTheDocument();
    });

    it('puts a complete date in the address', async () => {
        const get = vi.spyOn(router, 'get').mockImplementation(() => undefined);
        await renderPage('Riwayat/Index', Index, changes(null));

        fireEvent.change(screen.getByLabelText('Dari tanggal'), { target: { value: '0002-02-01' } });
        expect(get).not.toHaveBeenCalled();

        fireEvent.change(screen.getByLabelText('Dari tanggal'), { target: { value: '2027-02-01' } });
        expect(decodeURIComponent(String(get.mock.calls[0]?.[0]))).toContain('filter[dari]=2027-02-01');
    });
});

describe('Riwayat pendaftaran', () => {
    it('links a registration that can be opened and names a deleted one', async () => {
        await renderPage('Riwayat/Pendaftaran', Pendaftaran, {
            ...sharedProps(),
            t,
            entries: result([step, { ...step, id: 2, name: 'Murid Lama', url: null, deleted: true, from: null }]),
            options: { staff: [], areas: [] },
        });

        expect(screen.getAllByRole('link', { name: /Murid Contoh/ })[0]).toHaveAttribute('href', step.url);
        expect(screen.getAllByText('Satu menjadi Dua').length).toBeGreaterThan(0);
        expect(screen.getAllByText('Sudah dihapus').length).toBeGreaterThan(0);
        expect(screen.queryByRole('link', { name: /Murid Lama/ })).not.toBeInTheDocument();
    });
});
