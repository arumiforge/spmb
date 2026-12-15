import { render, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import '@/components/spmb/test-dom';
import { resetPage, router, setPage } from '@/components/spmb/test-inertia';

import HasilSeleksi from './HasilSeleksi';
import type { HasilSeleksiProps, ResultCounts, ResultRow, RowResult } from './hasil/types';

vi.mock('@inertiajs/react', () => import('@/components/spmb/test-inertia'));

const t = {
    HasilSeleksi: {
        scopeFilter: 'Tombol di bawah berlaku untuk semua {0} calon murid yang sesuai filter.',
        scopeSelected: '{0} calon murid dipilih. Tombol di bawah hanya berlaku untuk yang dipilih.',
        decideBulk: 'Tetapkan hasil',
        approveBulk: 'Setujui',
        attachBulk: 'Masukkan ke pengumuman',
        selectRow: 'Pilih {0}',
        decide: 'Tetapkan',
        decideFor: 'Tetapkan hasil {0}',
        change: 'Ubah',
        changeFor: 'Ubah hasil {0}',
        reopen: 'Buka lagi',
        reopenFor: 'Buka lagi hasil {0}',
        reopenTitle: 'Buka lagi hasil {0}?',
        reopenVisible: 'Pengumuman "{0}" sudah tayang.',
        reason: 'Alasan',
        reasonRequired: 'Tulis alasan, minimal 5 huruf.',
        decideTitle: 'Hasil seleksi {0}',
        decideTitleBulk: 'Tetapkan hasil untuk {0} calon murid',
        decidePreview: '{0} calon murid akan mendapat hasil ini.',
        decidePreviewLocked: '{0} dilewati karena hasilnya sudah disetujui atau diumumkan.',
        outcome: 'Hasil seleksi',
        outcomeRequired: 'Pilih hasil seleksi.',
        placedClass: 'Diterima di kelas',
        classOwn: 'Kelas pilihan masing-masing',
        note: 'Catatan untuk orang tua (boleh kosong)',
        save: 'Simpan sebagai Draf',
        approve: 'Setujui',
        approveTitle: 'Setujui hasil {0} calon murid?',
        approveVisibleWarning: '{0} hasil sudah ada di pengumuman yang tayang, jadi langsung terlihat oleh orang tua.',
        attachTitle: 'Masukkan hasil ke pengumuman',
        attachPreview: '{0} hasil yang sudah disetujui akan dimasukkan.',
        attachPreviewSkipped: '{0} dilewati (masih draf, belum ada hasil, atau sudah tayang).',
        attach: 'Masukkan',
        announcementsTitle: 'Pengumuman hasil',
        cancel: 'Batal',
    },
};

const meta = {
    page: 1,
    perPage: 25,
    total: 4,
    lastPage: 1,
    sort: 'nomor',
    q: '',
    filters: {},
    sortable: ['nomor', 'nama', 'nilai'],
    defaultSort: 'nomor',
    perPageOptions: [25, 50],
    defaultPerPage: 25,
};

const result = (status: RowResult['status'], overrides: Partial<RowResult> = {}): RowResult => ({
    id: 1,
    outcome: 'diterima',
    outcomeLabel: 'Diterima',
    placedClassId: 1,
    placedClass: 'Reguler',
    note: null,
    status,
    announcement: null,
    ...overrides,
});

const row = (id: number, name: string, value: RowResult | null, classTypeId = 1): ResultRow => ({
    id,
    number: `PMB-2027-000${id}`,
    name,
    classTypeId,
    className: classTypeId === 2 ? 'Tahfidz' : 'Reguler',
    waveName: 'Gelombang 1',
    session: null,
    score: null,
    result: value,
    url: `/admin/pendaftar/${id}`,
});

const rows: ResultRow[] = [
    row(1, 'Budi Santoso', null, 2),
    row(2, 'Citra Lestari', result('draft')),
    row(3, 'Dewi Anggraini', result('approved')),
    row(4, 'Eko Prasetyo', result('published', { announcement: { id: 9, title: 'Hasil Gelombang 1', visible: true } })),
];

const counts: ResultCounts = {
    total: 4,
    none: 1,
    draft: 1,
    approved: 1,
    published: 1,
    attachable: 1,
    draftOnVisible: 0,
};

const links = {
    decide: '/admin/hasil-seleksi/tetapkan',
    approve: '/admin/hasil-seleksi/setujui',
    reopen: '/admin/hasil-seleksi/buka',
    attach: '/admin/hasil-seleksi/masukkan',
    announcements: '/admin/pengumuman',
    settings: '/admin/pengaturan/hasil-seleksi',
};

const show = (props: Partial<HasilSeleksiProps> = {}) =>
    setPage({
        url: '/admin/hasil-seleksi?filter%5Bkelas%5D=1',
        props: {
            t,
            results: { data: rows, meta, counts },
            year: { code: '2027/2028' },
            options: {
                waves: [{ value: '1', label: 'Gelombang 1' }],
                classes: [
                    { value: '1', label: 'Reguler', active: true },
                    { value: '2', label: 'Tahfidz', active: true },
                ],
                sessions: [],
                outcomes: [
                    { value: 'diterima', label: 'Diterima', placed: true },
                    { value: 'cadangan', label: 'Cadangan', placed: false },
                ],
            },
            announcements: [
                {
                    id: 9,
                    title: 'Hasil Gelombang 1',
                    status: 'published',
                    publishAt: 'Senin, 1 Maret 2027 08.00',
                    visible: true,
                    attached: 1,
                },
            ],
            show: { scores: false },
            access: { decide: true, approve: true },
            limits: { note: 255, reasonMin: 5, reasonMax: 255 },
            links,
            ...props,
        } as never,
    });

beforeEach(() => {
    router.post.mockReset();
    router.get.mockReset();
});
afterEach(() => resetPage());

describe('Pengumuman/HasilSeleksi', () => {
    it('shows the counts of the filter and what each bulk button would take', () => {
        show();
        render(<HasilSeleksi />);

        expect(document.querySelector('dd[data-count="total"]')).toHaveTextContent('4');
        expect(screen.getByTestId('hasil-scope')).toHaveTextContent('semua 4 calon murid');
        expect(screen.getByTestId('hasil-decide-bulk')).toHaveTextContent('Tetapkan hasil (2)');
        expect(screen.getByTestId('hasil-approve-bulk')).toHaveTextContent('Setujui (1)');
        expect(screen.getByTestId('hasil-attach-bulk')).toHaveTextContent('Masukkan ke pengumuman (1)');
        expect(screen.getAllByTestId('hasil-decide-1').length).toBeGreaterThan(0);
        expect(screen.getAllByTestId('hasil-reopen-3').length).toBeGreaterThan(0);
        expect(screen.queryByTestId('hasil-decide-3')).toBeNull();
    });

    it('decides one child, starting at the class chosen at registration', async () => {
        const user = userEvent.setup();
        show();
        render(<HasilSeleksi />);

        await user.click(screen.getAllByTestId('hasil-decide-1')[0]!);
        const dialog = await screen.findByRole('dialog');
        expect(dialog).toHaveTextContent('Hasil seleksi Budi Santoso');

        await user.click(within(dialog).getByTestId('hasil-decide-save'));
        expect(dialog).toHaveTextContent('Pilih hasil seleksi.');
        expect(router.post).not.toHaveBeenCalled();

        await user.click(within(dialog).getByRole('radio', { name: 'Diterima' }));
        expect(within(dialog).getByRole('combobox')).toHaveTextContent('Tahfidz');
        await user.type(within(dialog).getByLabelText('Catatan untuk orang tua (boleh kosong)'), ' Selamat ');
        await user.click(within(dialog).getByTestId('hasil-decide-save'));

        expect(router.post).toHaveBeenCalledWith(
            links.decide,
            { registration_ids: [1], query: 'filter%5Bkelas%5D=1', hasil: 'diterima', kelas: '2', catatan: 'Selamat' },
            expect.anything(),
        );
    });

    it('decides every row of the filter, saying how many are skipped', async () => {
        const user = userEvent.setup();
        show();
        render(<HasilSeleksi />);

        await user.click(screen.getByTestId('hasil-decide-bulk'));
        const dialog = await screen.findByRole('dialog');
        expect(within(dialog).getByTestId('hasil-decide-preview')).toHaveTextContent(
            '2 calon murid akan mendapat hasil ini.',
        );
        expect(within(dialog).getByTestId('hasil-decide-preview')).toHaveTextContent('2 dilewati');

        await user.click(within(dialog).getByRole('radio', { name: 'Cadangan' }));
        expect(within(dialog).queryByRole('combobox')).toBeNull();
        await user.click(within(dialog).getByTestId('hasil-decide-save'));

        expect(router.post).toHaveBeenCalledWith(
            links.decide,
            { semua: 1, query: 'filter%5Bkelas%5D=1', hasil: 'cadangan', kelas: '', catatan: '' },
            expect.anything(),
        );
    });

    it('approves only the picked drafts after asking, naming the count', async () => {
        const user = userEvent.setup();
        show();
        render(<HasilSeleksi />);

        await user.click(screen.getAllByRole('checkbox', { name: 'Pilih Citra Lestari' })[0]!);
        await user.click(screen.getAllByRole('checkbox', { name: 'Pilih Dewi Anggraini' })[0]!);
        expect(screen.getByTestId('hasil-scope')).toHaveTextContent('2 calon murid dipilih');
        expect(screen.getByTestId('hasil-approve-bulk')).toHaveTextContent('Setujui (1)');

        await user.click(screen.getByTestId('hasil-approve-bulk'));
        const dialog = await screen.findByRole('alertdialog');
        expect(dialog).toHaveTextContent('Setujui hasil 1 calon murid?');
        expect(router.post).not.toHaveBeenCalled();
        await user.click(within(dialog).getByRole('button', { name: 'Setujui' }));

        expect(router.post).toHaveBeenCalledWith(
            links.approve,
            { registration_ids: [2, 3], query: 'filter%5Bkelas%5D=1' },
            expect.anything(),
        );
    });

    it('warns when approving drafts that are on a visible announcement', async () => {
        const user = userEvent.setup();
        show({ results: { data: rows, meta, counts: { ...counts, draftOnVisible: 1 } } });
        render(<HasilSeleksi />);

        await user.click(screen.getByTestId('hasil-approve-bulk'));
        expect(await screen.findByRole('alertdialog')).toHaveTextContent(
            '1 hasil sudah ada di pengumuman yang tayang, jadi langsung terlihat oleh orang tua.',
        );
    });

    it('reopens a result only with a reason', async () => {
        const user = userEvent.setup();
        show();
        render(<HasilSeleksi />);

        await user.click(screen.getAllByTestId('hasil-reopen-4')[0]!);
        const dialog = await screen.findByRole('dialog');
        expect(dialog).toHaveTextContent('Pengumuman "Hasil Gelombang 1" sudah tayang.');

        await user.type(within(dialog).getByLabelText('Alasan'), 'Sal');
        await user.click(within(dialog).getByTestId('hasil-reopen-save'));
        expect(dialog).toHaveTextContent('Tulis alasan, minimal 5 huruf.');
        expect(router.post).not.toHaveBeenCalled();

        await user.type(within(dialog).getByLabelText('Alasan'), 'ah kelas');
        await user.click(within(dialog).getByTestId('hasil-reopen-save'));
        expect(router.post).toHaveBeenCalledWith(
            links.reopen,
            { registration_id: 4, alasan: 'Salah kelas', query: 'filter%5Bkelas%5D=1' },
            expect.anything(),
        );
    });

    it('attaches the approved results of the filter to the only result announcement', async () => {
        const user = userEvent.setup();
        show();
        render(<HasilSeleksi />);

        await user.click(screen.getByTestId('hasil-attach-bulk'));
        const form = await screen.findByTestId('hasil-attach-form');
        expect(form).toHaveTextContent('1 hasil yang sudah disetujui akan dimasukkan.');
        expect(form).toHaveTextContent('3 dilewati');
        expect(within(form).getByRole('radio', { name: /Hasil Gelombang 1/ })).toBeChecked();

        await user.click(within(form).getByTestId('hasil-attach-save'));
        expect(router.post).toHaveBeenCalledWith(
            links.attach,
            { semua: 1, query: 'filter%5Bkelas%5D=1', pengumuman_id: 9 },
            expect.anything(),
        );
    });

    it('offers no approval tools to users who may only decide', () => {
        show({
            announcements: [],
            access: { decide: true, approve: false },
            links: { ...links, approve: null, reopen: null, attach: null, announcements: null, settings: null },
        });
        render(<HasilSeleksi />);

        expect(screen.getByTestId('hasil-decide-bulk')).toBeEnabled();
        expect(screen.queryByTestId('hasil-approve-bulk')).toBeNull();
        expect(screen.queryByTestId('hasil-attach-bulk')).toBeNull();
        expect(screen.queryByTestId('hasil-announcements')).toBeNull();
        expect(screen.queryByTestId('hasil-reopen-3')).toBeNull();
    });
});
