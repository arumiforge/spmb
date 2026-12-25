import { router } from '@inertiajs/react';
import { screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, beforeEach, describe, expect, it, vi, type MockInstance } from 'vitest';

import '@/components/spmb/test-dom';
import { renderPage, sharedProps } from '@/test/inertia';

import Index from './Index';
import Pengaturan from './Pengaturan';
import { listProps, resultRow, rowResult, settingsProps } from './test-fixtures';
import type { HasilSeleksiProps, PengaturanHasilProps, ResultRow } from './types';

const UI = 'HasilSeleksi.ui';
const SET = 'HasilSeleksi.settings.ui';

// The names in labels come from the page's texts; without texts a label is its key, so give those that are needed.
const i18n = {
    HasilSeleksi: {
        ui: {
            selectRow: 'Pilih {name}',
            decideFor: 'Tetapkan {name}',
            changeFor: 'Ubah {name}',
            reopenFor: 'Buka lagi {name}',
            scopeSelected: '{count} dipilih',
            scopeAll: 'Semua {count} dipilih',
            attachVisible: 'Langsung terlihat: {count}',
        },
    },
};

const rows = [
    resultRow({ id: 1, name: 'Budi Contoh' }),
    resultRow({ id: 2, name: 'Citra Contoh', result: rowResult() }),
    resultRow({ id: 3, name: 'Dewi Contoh', result: rowResult({ status: 'approved', attachable: true }) }),
];

const list = (overrides: Partial<HasilSeleksiProps> = {}, data: ResultRow[] = rows) => {
    const shared = sharedProps();

    return renderPage('Pengumuman/HasilSeleksi/Index', Index, {
        ...shared,
        ...listProps(data, overrides),
        t: { ...shared.t, ...i18n },
    });
};
const settings = (overrides: Partial<PengaturanHasilProps> = {}) =>
    renderPage('Pengumuman/HasilSeleksi/Pengaturan', Pengaturan, { ...sharedProps(), ...settingsProps(overrides) });

/** The table; the phone cards next to it are hidden by CSS, which jsdom does not read. */
const table = () => within(screen.getByRole('table', { name: `${UI}.tableLabel` }));
const bulk = () => within(screen.getByTestId('hasil-bulk'));

let post: MockInstance<typeof router.post>;

beforeEach(() => {
    post = vi.spyOn(router, 'post').mockImplementation(() => {});
});
afterEach(() => vi.restoreAllMocks());

const choose = async (user: ReturnType<typeof userEvent.setup>, label: string, option: string) => {
    await user.click(within(screen.getByRole('dialog')).getByRole('combobox', { name: label }));
    await user.click(await screen.findByRole('option', { name: option }));
};

describe('Pengumuman/HasilSeleksi/Index', () => {
    it('is read only without the right to approve, and calls scores advice', async () => {
        await list({ abilities: { approve: false }, actions: null });
        expect(screen.getByText(`${UI}.readOnly`)).toBeInTheDocument();
        expect(screen.getByText(`${UI}.scoreAdvice`)).toBeInTheDocument();
        expect(screen.queryAllByRole('checkbox')).toHaveLength(0);
        expect(screen.queryByTestId('hasil-bulk')).not.toBeInTheDocument();
    });

    it('leaves the scores out when the school has no tests, and explains a missing year', async () => {
        const { unmount } = await list({ scores: false });
        expect(table().queryByText(`${UI}.colScore`)).not.toBeInTheDocument();
        expect(screen.queryByText(`${UI}.scoreAdvice`)).not.toBeInTheDocument();
        unmount();

        await list({ results: null, options: null });
        expect(screen.getByText(`${UI}.noYearTitle`)).toBeInTheDocument();
    });

    it('decides one applicant: a class only for outcomes that place somebody', async () => {
        const user = userEvent.setup();
        await list();
        await user.click(table().getByRole('button', { name: 'Tetapkan Budi Contoh' }));
        expect(screen.queryByRole('combobox', { name: `${UI}.placedClass` })).not.toBeInTheDocument();
        await choose(user, `${UI}.outcome`, 'Diterima');
        await choose(user, `${UI}.placedClass`, 'Reguler');
        await choose(user, `${UI}.outcome`, 'Cadangan');
        expect(screen.queryByRole('combobox', { name: `${UI}.placedClass` })).not.toBeInTheDocument();
        await user.type(screen.getByRole('textbox', { name: `${UI}.note` }), 'Tunggu kabar');
        await user.click(screen.getByRole('button', { name: `${UI}.saveDraft` }));
        expect(post.mock.calls[0]?.[1]).toEqual({
            ids: [1],
            outcome_id: 2,
            class_type_id: null,
            note: 'Tunggu kabar',
        });
    });

    it('approves everybody in the filter only after a confirmation', async () => {
        const user = userEvent.setup();
        await list();
        expect(bulk().getByRole('button', { name: `${UI}.approveBulk` })).toBeDisabled();
        await user.click(bulk().getByRole('button', { name: `${UI}.selectAllFilter` }));
        expect(bulk().getByText('Semua 40 dipilih')).toBeInTheDocument();
        await user.click(bulk().getByRole('button', { name: `${UI}.approveBulk` }));
        expect(post).not.toHaveBeenCalled();
        await user.click(await screen.findByRole('button', { name: `${UI}.approve` }));
        await waitFor(() => expect(post).toHaveBeenCalledTimes(1));
        expect(post.mock.calls[0]?.[0]).toMatch(/^\/admin\/hasil-seleksi\/setujui/);
        expect(post.mock.calls[0]?.[1]).toEqual({ all: true });
    });

    it('warns that families see results at once when the announcement is already shown', async () => {
        const user = userEvent.setup();
        await list();
        await user.click(table().getByRole('checkbox', { name: 'Pilih Dewi Contoh' }));
        await user.click(table().getByRole('checkbox', { name: 'Pilih Budi Contoh' }));
        await user.click(bulk().getByRole('button', { name: `${UI}.attachBulk` }));
        const dialog = within(await screen.findByRole('dialog'));
        expect(dialog.getByRole('alert')).toHaveTextContent('Langsung terlihat: 1');
        await user.click(dialog.getByRole('button', { name: `${UI}.attachNow` }));
        expect(post.mock.calls[0]?.[1]).toEqual({ ids: [3, 1], announcement_id: 8 });
    });

    it('opens an approved result again only with a reason', async () => {
        const user = userEvent.setup();
        await list();
        await user.click(table().getByRole('button', { name: 'Buka lagi Dewi Contoh' }));
        const submit = screen.getByRole('button', { name: `${UI}.reopen` });
        expect(submit).toBeDisabled();
        await user.type(screen.getByRole('textbox', { name: `${UI}.reason` }), 'Kelas salah');
        await user.click(submit);
        expect(post.mock.calls[0]?.[1]).toEqual({ id: 3, reason: 'Kelas salah' });
    });
});

describe('Pengumuman/HasilSeleksi/Pengaturan', () => {
    it('keeps code and class choice of a used outcome, which cannot be deleted', async () => {
        const user = userEvent.setup();
        const put = vi.spyOn(router, 'put').mockImplementation(() => undefined);
        await settings();
        const used = within(screen.getByRole('article', { name: 'Cadangan' }));
        expect(used.queryByRole('button', { name: `${SET}.deleteFor` })).not.toBeInTheDocument();
        await user.click(used.getByRole('button', { name: `${SET}.editFor` }));
        const dialog = within(screen.getByRole('dialog'));
        expect(dialog.getByRole('textbox', { name: `${SET}.code` })).toBeDisabled();
        expect(dialog.getByRole('switch', { name: `${SET}.placed` })).toBeDisabled();
        await user.type(dialog.getAllByRole('textbox')[1]!, 'Waiting list');
        await user.click(dialog.getByRole('button', { name: `${SET}.save` }));
        expect(put.mock.calls[0]?.[1]).toEqual({
            label: { id: 'Cadangan', en: 'Waiting list' },
            code: 'cadangan',
            is_placed: false,
        });
    });

    it('saves the note per language and links to the one place where scores are switched on', async () => {
        const user = userEvent.setup();
        await settings();
        expect(screen.getByText(`${SET}.scoresHidden`)).toBeInTheDocument();
        expect(screen.getByRole('link', { name: `${SET}.scoresLink` })).toHaveAttribute('href', '/pengaturan/alur');
        await user.type(screen.getAllByRole('textbox')[1]!, 'Please re-register.');
        await user.click(screen.getByRole('button', { name: `${SET}.noteSave` }));
        expect(post.mock.calls[0]?.slice(0, 2)).toEqual([
            '/pengaturan/hasil-seleksi/catatan',
            { note: { id: 'Silakan daftar ulang.', en: 'Please re-register.' } },
        ]);
    });
});
