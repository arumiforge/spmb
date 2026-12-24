import { router } from '@inertiajs/react';
import { screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, describe, expect, it, vi } from 'vitest';

import '@/components/spmb/test-dom';
import { renderPage, sharedProps } from '@/test/inertia';

import RiwayatJadwal from './RiwayatJadwal';
import type { ChangeRow, RiwayatJadwalProps } from './riwayat/types';

const moved: ChangeRow = {
    id: 4,
    day: 'Senin, 1 Maret 2027',
    time: '09:15',
    applicant: { name: 'Ahmad Contoh', number: 'A-2027-0001', deleted: false, url: '/admin/pendaftar/7/tes' },
    kind: 'moved',
    kindLabel: 'Dipindah',
    from: { day: 'Rabu, 10 Maret 2027', time: '08:00–10:00', room: 'Ruang 1', deleted: true },
    to: { day: 'Kamis, 11 Maret 2027', time: '13:00–15:00', room: 'Ruang 2', deleted: false },
    reason: 'Sakit',
    by: 'Bu Panitia',
};

const base: RiwayatJadwalProps = {
    title: 'Riwayat Jadwal',
    description: 'Catatan setiap perubahan jadwal tes pendaftar.',
    breadcrumbs: [{ label: 'Tes Penempatan' }, { label: 'Riwayat Jadwal' }],
    filters: { q: '', kind: '', from: '', to: '' },
    changes: [],
    pagination: { page: 1, lastPage: 1, total: 0, previous: null, next: null },
    kinds: [
        { value: 'moved', label: 'Dipindah' },
        { value: 'removed', label: 'Dihapus dari jadwal' },
    ],
    urls: { index: '/admin/tes/riwayat-jadwal' },
};

function render(overrides: Partial<RiwayatJadwalProps> = {}) {
    return renderPage(
        'Tes/RiwayatJadwal',
        RiwayatJadwal,
        { ...sharedProps({}), ...base, ...overrides },
        '/admin/tes/riwayat-jadwal',
    );
}

afterEach(() => vi.restoreAllMocks());

describe('Tes/RiwayatJadwal', () => {
    it('shows a move with both sessions, the reason and who did it, in the table and on the card', async () => {
        await render({ changes: [moved] });

        for (const view of [screen.getByRole('table'), screen.getByRole('list', { name: 'TesRiwayat.listTitle' })]) {
            const row = within(view);
            expect(row.getByRole('link', { name: 'Ahmad Contoh' })).toHaveAttribute('href', '/admin/pendaftar/7/tes');
            expect(row.getByText('Dipindah')).toHaveAttribute('data-tone', 'warning');
            expect(row.getByText('TesRiwayat.from')).toBeInTheDocument();
            expect(row.getByText('Ruang 1 TesRiwayat.sessionDeleted')).toBeInTheDocument();
            expect(row.getByText('Ruang 2')).toBeInTheDocument();
            expect(row.getByText('Sakit')).toBeInTheDocument();
            expect(row.getByText('Bu Panitia')).toBeInTheDocument();
        }
    });

    it('reads clearly when the system did it, the applicant is deleted and the session is gone', async () => {
        await render({
            changes: [
                {
                    ...moved,
                    applicant: { ...moved.applicant, deleted: true, url: null },
                    kind: 'removed',
                    kindLabel: 'Dihapus dari jadwal',
                    from: { day: null, time: null, room: null, deleted: true },
                    to: null,
                    reason: null,
                    by: null,
                },
            ],
        });

        const table = within(screen.getByRole('table'));
        expect(table.queryByRole('link')).not.toBeInTheDocument();
        expect(table.getByText('TesRiwayat.applicantDeleted')).toBeInTheDocument();
        expect(table.getByText('TesRiwayat.sessionUnknown')).toBeInTheDocument();
        expect(table.getByText('TesRiwayat.noSchedule')).toBeInTheDocument();
        expect(table.getByText('TesRiwayat.noReason')).toBeInTheDocument();
        expect(table.getByText('TesRiwayat.bySystem')).toBeInTheDocument();
    });

    it('tells an empty log from a filter without a match', async () => {
        const { unmount } = await render();
        expect(screen.getByText('TesRiwayat.emptyTitle')).toBeInTheDocument();
        expect(screen.queryByRole('form')).not.toBeInTheDocument();
        unmount();

        await render({ filters: { ...base.filters, q: 'tidak ada' } });
        expect(screen.getByText('TesRiwayat.noMatchTitle')).toBeInTheDocument();
        expect(screen.getByRole('searchbox')).toHaveValue('tidak ada');
    });

    it('sends only the filters that are set', async () => {
        const visit = vi.spyOn(router, 'get').mockImplementation(() => undefined);
        const user = userEvent.setup();
        await render({ changes: [moved], filters: { ...base.filters, from: '2027-03-01' } });

        await user.type(screen.getByRole('searchbox'), ' Ahmad ');
        await user.click(screen.getByRole('button', { name: 'TesRiwayat.filter' }));

        await waitFor(() =>
            expect(visit).toHaveBeenCalledWith(
                '/admin/tes/riwayat-jadwal',
                { q: 'Ahmad', dari: '2027-03-01' },
                { preserveScroll: true },
            ),
        );
    });

    it('pages through a long log', async () => {
        await render({
            changes: [moved],
            pagination: { page: 1, lastPage: 2, total: 60, previous: null, next: '/admin/tes/riwayat-jadwal?page=2' },
        });

        expect(screen.getByRole('link', { name: 'TesRiwayat.next' })).toHaveAttribute(
            'href',
            '/admin/tes/riwayat-jadwal?page=2',
        );
        expect(screen.queryByRole('link', { name: 'TesRiwayat.previous' })).not.toBeInTheDocument();
    });
});
