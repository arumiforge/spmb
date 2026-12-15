import { render, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import '@/components/spmb/test-dom';
import { resetPage, router, setPage } from '@/components/spmb/test-inertia';

import NilaiPersetujuanSesi from './NilaiPersetujuanSesi';
import type { NilaiPersetujuanSesiProps, ScoreCell, ScoreRow } from './persetujuan/types';

vi.mock('@inertiajs/react', () => import('@/components/spmb/test-inertia'));

const t = {
    TesNilaiPersetujuan: {
        approve: 'Setujui',
        approveAll: 'Setujui semua yang lengkap',
        approveSelected: 'Setujui yang dipilih',
        approveTitle: 'Setujui nilai {0} peserta?',
        publish: 'Umumkan',
        publishAll: 'Umumkan semua yang disetujui',
        publishSelected: 'Umumkan yang dipilih',
        publishTitle: 'Umumkan nilai {0} peserta?',
        selectRow: 'Pilih {0}',
        reopen: 'Buka lagi',
        reopenFor: 'Buka lagi nilai {0} untuk {1}',
        reason: 'Alasan',
        reasonRequired: 'Tulis alasan, minimal 5 huruf.',
        noteFor: 'Catatan panitia untuk {0}',
        noteLabel: 'Catatan',
        noteSave: 'Simpan catatan',
        searchRoster: 'Cari nama atau nomor pendaftaran',
    },
};

const links = {
    approve: '/admin/tes/nilai/persetujuan/sesi/7/setujui',
    publish: '/admin/tes/nilai/persetujuan/sesi/7/umumkan',
    reopen: '/admin/tes/nilai/persetujuan/sesi/7/buka',
    note: '/admin/tes/nilai/persetujuan/sesi/7/catatan',
    back: '/admin/tes/nilai/persetujuan',
    entry: null,
};

const cell = (componentId: number, resultId: number | null, value: string | null, status: ScoreCell['status']) => ({
    componentId,
    resultId,
    value,
    status,
    note: null,
});

const row = (id: number, name: string, overrides: Partial<ScoreRow> = {}): ScoreRow => ({
    id,
    seat: id,
    number: `SPMB-2027-1-000${id}`,
    name,
    className: 'Reguler',
    attendance: 'finished',
    cells: [cell(1, id * 10 + 1, '90', 'draft'), cell(2, id * 10 + 2, '70', 'draft')],
    complete: true,
    status: 'draft',
    total: '160',
    weightedTotal: '83,33',
    recommendation: null,
    canApprove: true,
    canPublish: false,
    ...overrides,
});

const rows: ScoreRow[] = [
    row(1, 'Budi Santoso'),
    row(2, 'Citra Lestari', {
        cells: [cell(1, 21, '80', 'draft'), cell(2, null, null, null)],
        complete: false,
        canApprove: false,
    }),
    row(3, 'Dewi Anggraini', {
        cells: [cell(1, 31, '88', 'approved'), cell(2, 32, '75', 'approved')],
        status: 'approved',
        canApprove: false,
        canPublish: true,
    }),
    row(4, 'Eko Prasetyo'),
];

const show = (props: Partial<NilaiPersetujuanSesiProps> = {}) =>
    setPage({
        props: {
            t,
            session: { id: 7, label: 'Sesi 1', day: 'Sabtu, 12 Juni 2027', time: '07.30–09.30', room: 'Ruang 1' },
            components: [
                { id: 1, name: 'Akademik', kind: 'score', weight: '2' },
                { id: 2, name: 'Wawancara', kind: 'score', weight: '1' },
            ],
            rows,
            counts: { seated: 4, complete: 3, draft: 5, approved: 2, published: 0, toApprove: 2, toPublish: 1 },
            links,
            ...props,
        } as never,
    });

beforeEach(() => router.post.mockReset());
afterEach(() => resetPage());

describe('Tes/NilaiPersetujuanSesi', () => {
    it('shows the counts and the ready rows on each action', () => {
        show();
        render(<NilaiPersetujuanSesi />);

        expect(document.querySelector('[data-count="seated"]')).toHaveTextContent('4');
        expect(screen.getByTestId('nilai-setujui')).toHaveTextContent('Setujui semua yang lengkap (2)');
        expect(screen.getByTestId('nilai-umumkan')).toHaveTextContent('Umumkan semua yang disetujui (1)');
        expect(screen.getAllByText('83,33').length).toBeGreaterThan(0);
    });

    it('approves every complete draft row after asking, naming the count', async () => {
        const user = userEvent.setup();
        show();
        render(<NilaiPersetujuanSesi />);

        await user.click(screen.getByTestId('nilai-setujui'));
        const dialog = await screen.findByRole('alertdialog');
        expect(dialog).toHaveTextContent('Setujui nilai 2 peserta?');
        expect(router.post).not.toHaveBeenCalled();
        await user.click(within(dialog).getByRole('button', { name: 'Setujui' }));

        expect(router.post).toHaveBeenCalledWith(links.approve, { registration_ids: [] }, expect.anything());
    });

    it('sends only the chosen ready rows', async () => {
        const user = userEvent.setup();
        show();
        render(<NilaiPersetujuanSesi />);

        await user.click(screen.getAllByRole('checkbox', { name: 'Pilih Eko Prasetyo' })[0]!);
        await user.click(screen.getAllByRole('checkbox', { name: 'Pilih Citra Lestari' })[0]!);
        expect(screen.getByTestId('nilai-setujui')).toHaveTextContent('Setujui yang dipilih (1)');
        expect(screen.getByTestId('nilai-umumkan')).toBeDisabled();

        await user.click(screen.getByTestId('nilai-setujui'));
        const dialog = await screen.findByRole('alertdialog');
        expect(dialog).toHaveTextContent('Setujui nilai 1 peserta?');
        await user.click(within(dialog).getByRole('button', { name: 'Setujui' }));

        expect(router.post).toHaveBeenCalledWith(links.approve, { registration_ids: [4] }, expect.anything());
    });

    it('publishes the approved rows after asking', async () => {
        const user = userEvent.setup();
        show();
        render(<NilaiPersetujuanSesi />);

        await user.click(screen.getByTestId('nilai-umumkan'));
        const dialog = await screen.findByRole('alertdialog');
        expect(dialog).toHaveTextContent('Umumkan nilai 1 peserta?');
        await user.click(within(dialog).getByRole('button', { name: 'Umumkan' }));

        expect(router.post).toHaveBeenCalledWith(links.publish, { registration_ids: [] }, expect.anything());
    });

    it('needs a reason before opening an approved value again', async () => {
        const user = userEvent.setup();
        show();
        render(<NilaiPersetujuanSesi />);

        await user.click(screen.getAllByTestId('nilai-buka-31')[0]!);
        const dialog = await screen.findByRole('dialog');
        const field = within(dialog).getByLabelText(/Alasan/);
        await user.type(field, 'Sal');
        await user.click(within(dialog).getByRole('button', { name: /Buka lagi/ }));
        expect(router.post).not.toHaveBeenCalled();
        expect(within(dialog).getByText('Tulis alasan, minimal 5 huruf.')).toBeInTheDocument();

        await user.type(field, 'ah ketik');
        await user.click(within(dialog).getByRole('button', { name: /Buka lagi/ }));
        expect(router.post).toHaveBeenCalledWith(
            links.reopen,
            { result_id: 31, alasan: 'Salah ketik' },
            expect.anything(),
        );
    });

    it('keeps a committee note', async () => {
        const user = userEvent.setup();
        show();
        render(<NilaiPersetujuanSesi />);

        await user.click(screen.getAllByRole('button', { name: 'Catatan panitia untuk Budi Santoso' })[0]!);
        const dialog = await screen.findByRole('dialog');
        await user.type(within(dialog).getByLabelText(/Catatan/), 'Disarankan kelas tahfidz');
        await user.click(within(dialog).getByRole('button', { name: /Simpan catatan/ }));

        expect(router.post).toHaveBeenCalledWith(
            links.note,
            { registration_id: 1, catatan: 'Disarankan kelas tahfidz' },
            expect.anything(),
        );
    });

    it('filters the roster by name or number', async () => {
        const user = userEvent.setup();
        show();
        render(<NilaiPersetujuanSesi />);

        await user.type(screen.getByRole('searchbox'), 'dewi');
        expect(document.querySelectorAll('tr[data-registration]')).toHaveLength(1);
    });
});
