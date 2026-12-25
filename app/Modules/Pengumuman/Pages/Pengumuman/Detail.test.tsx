import { router } from '@inertiajs/react';
import { screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, beforeEach, describe, expect, it, vi, type MockInstance } from 'vitest';

import '@/components/spmb/test-dom';
import { renderPage, sharedProps } from '@/test/inertia';

import Detail from './Detail';
import type { AnnouncementDetail, DetailProps } from './types';

const url = '/admin/pengumuman/7';

const announcement: AnnouncementDetail = {
    id: 7,
    slug: 'hasil-seleksi',
    title: 'Hasil Seleksi',
    kind: 'result',
    wave: null,
    state: 'draft',
    publishWhen: null,
    publicUrl: null,
    versions: [{ locale: 'id', dir: 'ltr', translated: true, title: 'Hasil Seleksi', html: '<p>Isi</p>' }],
    writer: 'Petugas Satu',
    approver: null,
    updated: null,
    results: { total: 5, ready: 3, shown: 0 },
    steps: [],
};

const actions: DetailProps['actions'] = {
    back: '/admin/pengumuman',
    edit: `${url}/ubah`,
    delete: `${url}/hapus`,
    approve: `${url}/setujui`,
    publish: `${url}/terbitkan`,
    return: null,
    results: null,
};

// Only the texts with a number in them; every other label is its key.
const t = {
    Pengumuman: { dialog: { publishResults: '{count} keluarga', approveResults: '{count} keluarga nanti' } },
};

const show = (overrides: { announcement?: Partial<AnnouncementDetail>; actions?: Partial<typeof actions> } = {}) =>
    renderPage('Pengumuman/Pengumuman/Detail', Detail, {
        ...sharedProps({ t }),
        announcement: { ...announcement, ...overrides.announcement },
        approveAt: '2027-02-01T08:00',
        timezone: 'WIB',
        limits: { reasonMin: 5, reasonMax: 255 },
        abilities: { approve: true },
        actions: { ...actions, ...overrides.actions },
    });

let post: MockInstance<typeof router.post>;
const button = (key: string) => screen.getByRole('button', { name: `Pengumuman.detail.${key}` });

beforeEach(() => {
    post = vi.spyOn(router, 'post').mockImplementation(() => {});
});
afterEach(() => {
    vi.restoreAllMocks();
});

describe('Pengumuman/Detail', () => {
    it('says how many families will see a result before publishing', async () => {
        await show();
        await userEvent.click(button('publishNow'));
        const dialog = await screen.findByRole('alertdialog');
        expect(within(dialog).getByText(/3 keluarga/)).toBeInTheDocument();
        await userEvent.click(within(dialog).getByRole('button', { name: 'Pengumuman.dialog.publishConfirm' }));
        await vi.waitFor(() => expect(post).toHaveBeenCalledWith(actions.publish, {}, expect.anything()));
    });

    it('approves with the publish time in the dialog', async () => {
        await show();
        await userEvent.click(button('approve'));
        const dialog = screen.getByRole('dialog');
        expect(within(dialog).getByText(/3 keluarga nanti/)).toBeInTheDocument();
        expect(within(dialog).getByLabelText('Pengumuman.dialog.approveField')).toHaveValue('2027-02-01T08:00');
        await userEvent.click(within(dialog).getByRole('button', { name: 'Pengumuman.dialog.approveConfirm' }));
        expect(post).toHaveBeenCalledWith(actions.approve, { publish_at: '2027-02-01T08:00' }, expect.anything());
    });

    it('needs a real reason to take it back', async () => {
        const back = `${url}/kembalikan`;
        await show({
            announcement: { state: 'live' },
            actions: { approve: null, publish: null, delete: null, return: back },
        });
        await userEvent.click(button('return'));
        const dialog = screen.getByRole('dialog');
        expect(within(dialog).getByText(/Pengumuman\.dialog\.returnResults/)).toBeInTheDocument();
        const reason = within(dialog).getByLabelText('Pengumuman.dialog.reason');
        const submit = within(dialog).getByRole('button', { name: 'Pengumuman.dialog.returnConfirm' });
        await userEvent.type(reason, ' x ');
        await userEvent.click(submit);
        expect(within(dialog).getByRole('alert')).toBeInTheDocument();
        expect(reason).toBeInvalid();
        expect(post).not.toHaveBeenCalled();
        await userEvent.type(reason, 'Tanggal salah');
        await userEvent.click(submit);
        expect(post).toHaveBeenCalledWith(back, { reason: 'x Tanggal salah' }, expect.anything());
    });

    it('offers only the steps the server allows', async () => {
        await show({ actions: { approve: null, publish: null } });
        expect(screen.queryByRole('button', { name: /approve|publishNow|return/ })).not.toBeInTheDocument();
        expect(button('delete')).toBeInTheDocument();
    });
});
