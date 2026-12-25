import { router } from '@inertiajs/react';
import { act, screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, beforeEach, describe, expect, it, vi, type MockInstance } from 'vitest';

import '@/components/spmb/test-dom';
import { renderPage, sharedProps } from '@/test/inertia';

import NilaiPersetujuanSesi from './NilaiPersetujuanSesi';
import { approvedOf } from './persetujuan/scores';
import { sessionProps } from './persetujuan/test-fixtures';
import type { NilaiPersetujuanSesiProps } from './persetujuan/types';

const UI = 'NilaiPersetujuan.ui';
const { actions } = sessionProps();
const width = window.innerWidth;

// The names in labels come from the page's texts; without texts a label is its key, so give those that are needed.
const i18n = {
    NilaiPersetujuan: {
        ui: { select: 'Pilih {name}', reopenFor: 'Buka lagi nilai {name}', noteFor: 'Catatan panitia untuk {name}' },
    },
};

const show = (overrides: Partial<NilaiPersetujuanSesiProps> = {}) => {
    const shared = sharedProps();
    return renderPage('Tes/NilaiPersetujuanSesi', NilaiPersetujuanSesi, {
        ...shared,
        ...sessionProps(overrides),
        t: { ...shared.t, ...i18n },
    });
};

let post: MockInstance<typeof router.post>;

const options = () => post.mock.calls.at(-1)?.[2];
const pick = (name: string) => screen.getByRole('checkbox', { name: `Pilih ${name}` });

beforeEach(() => {
    post = vi.spyOn(router, 'post').mockImplementation(() => {});
});
afterEach(() => {
    vi.restoreAllMocks();
    window.innerWidth = width;
});

describe('Tes/NilaiPersetujuanSesi', () => {
    it('shows the values to read, without fields to change them', async () => {
        await show();
        expect(screen.getByText(`${UI}.about`)).toBeInTheDocument();
        const table = screen.getByRole('table', { name: `${UI}.roster` });
        expect(within(table).getAllByRole('row')).toHaveLength(5);
        expect(within(table).getByText('Datang lebih awal')).toBeInTheDocument();
        expect(within(table).getByText('Perlu didampingi')).toBeInTheDocument();
        expect(within(table).getAllByText(`${UI}.empty`)).toHaveLength(2);
        expect(within(table).queryByRole('textbox')).not.toBeInTheDocument();
        expect(screen.getByRole('link', { name: `${UI}.toEntry` })).toHaveAttribute('href', actions.entry);
    });

    it('approves the drafts of the chosen applicants after a confirmation', async () => {
        const user = userEvent.setup();
        await show();
        const approve = screen.getByTestId('nilai-setujui');
        expect(approve).toBeDisabled();
        // Nothing to approve for these two.
        expect(pick('Dewi Contoh')).toBeDisabled();
        expect(pick('Eko Contoh')).toBeDisabled();

        await user.click(screen.getByRole('checkbox', { name: `${UI}.selectAll` }));
        expect(pick('Budi Contoh')).toBeChecked();
        expect(pick('Citra Contoh')).toBeChecked();
        await user.click(pick('Budi Contoh'));
        await user.click(approve);
        expect(post).not.toHaveBeenCalled();
        await user.click(await screen.findByRole('button', { name: `${UI}.approveConfirm` }));
        await waitFor(() => expect(post).toHaveBeenCalledTimes(1));
        expect(post.mock.calls[0]?.slice(0, 2)).toEqual([actions.approve, { results: [21] }]);
    });

    it.each([
        [true, 'publishParents'],
        [false, 'publishHidden'],
    ])('announces every approved value and says whether parents see scores (%s)', async (parentsSeeScores, text) => {
        const user = userEvent.setup();
        await show({ parentsSeeScores });
        await user.click(screen.getByTestId('nilai-umumkan'));
        const dialog = await screen.findByRole('alertdialog');
        expect(dialog).toHaveTextContent(`${UI}.${text}`);
        expect(post).not.toHaveBeenCalled();
        await user.click(within(dialog).getByRole('button', { name: `${UI}.publishConfirm` }));
        await waitFor(() => expect(post).toHaveBeenCalledTimes(1));
        const results = approvedOf(sessionProps().rows);
        expect(results.length).toBeGreaterThan(0);
        expect(post.mock.calls[0]?.slice(0, 2)).toEqual([actions.publish, { results }]);
    });

    it('has nothing to announce while no value is approved', async () => {
        const rows = sessionProps().rows.map((row) => ({
            ...row,
            values: row.values.filter((value) => value.status !== 'approved'),
        }));
        await show({ rows });
        expect(screen.queryByTestId('nilai-umumkan')?.hasAttribute('disabled') ?? true).toBe(true);
    });

    it('opens chosen values again only with a reason, and shows what the server refuses', async () => {
        const user = userEvent.setup();
        await show();
        expect(screen.queryByRole('button', { name: 'Buka lagi nilai Budi Contoh' })).not.toBeInTheDocument();
        await user.click(screen.getByRole('button', { name: 'Buka lagi nilai Dewi Contoh' }));
        const dialog = await screen.findByRole('dialog');
        const submit = within(dialog).getByRole('button', { name: `${UI}.reopen` });
        const reason = within(dialog).getByRole('textbox', { name: `${UI}.reason` });

        await user.type(reason, 'ya');
        await user.click(submit);
        expect(within(dialog).getByText(`${UI}.reasonError`)).toBeInTheDocument();
        await user.type(reason, ' angka keliru');
        await user.click(submit);
        expect(within(dialog).getByText(`${UI}.reopenChooseFirst`)).toBeInTheDocument();
        expect(post).not.toHaveBeenCalled();

        const [math, reading] = within(dialog).getAllByRole('checkbox');
        await user.click(reading!);
        expect(within(dialog).getByText(`${UI}.reopenPublished`)).toBeInTheDocument();
        await user.click(reading!);
        await user.click(math!);
        await user.click(submit);
        expect(post.mock.calls[0]?.slice(0, 2)).toEqual([actions.reopen, { results: [31], reason: 'ya angka keliru' }]);

        act(() => {
            options()?.onError?.({ reason: 'Tulis alasannya.' });
            options()?.onFinish?.({} as never);
        });
        expect(within(dialog).getByText('Tulis alasannya.')).toBeInTheDocument();
        act(() => options()?.onSuccess?.({} as never));
        await waitFor(() => expect(screen.queryByRole('dialog')).not.toBeInTheDocument());
    });

    it('changes and removes the committee note', async () => {
        const user = userEvent.setup();
        await show();
        await user.click(screen.getByRole('button', { name: 'Catatan panitia untuk Citra Contoh' }));
        const field = await screen.findByRole('textbox', { name: `${UI}.note` });
        expect(field).toHaveValue('Perlu didampingi');
        await user.clear(field);
        await user.click(screen.getByRole('button', { name: `${UI}.noteSave` }));
        expect(post.mock.calls[0]?.slice(0, 2)).toEqual([actions.note, { registration: 2, recommendation: '' }]);
    });

    it('finds an applicant by name or number', async () => {
        const user = userEvent.setup();
        await show();
        const search = screen.getByRole('searchbox', { name: `${UI}.search` });
        await user.type(search, '0002');
        expect(screen.getByText('Citra Contoh')).toBeInTheDocument();
        expect(screen.queryByText('Budi Contoh')).not.toBeInTheDocument();
        await user.type(search, 'x');
        expect(screen.getByText(`${UI}.noMatch`)).toBeInTheDocument();
    });

    it('shows cards on a phone and hides the entry link from who cannot enter values', async () => {
        window.innerWidth = 360;
        await show({ abilities: { enter: false } });
        expect(screen.queryByRole('table')).not.toBeInTheDocument();
        expect(within(screen.getByRole('list', { name: `${UI}.roster` })).getAllByRole('listitem')).toHaveLength(4);
        expect(pick('Budi Contoh')).toBeEnabled();
        expect(screen.queryByRole('link', { name: `${UI}.toEntry` })).not.toBeInTheDocument();
    });

    it('says when there is nobody or nothing to approve', async () => {
        const { unmount } = await show({ rows: [] });
        expect(screen.getByText(`${UI}.noPeopleTitle`)).toBeInTheDocument();
        unmount();
        await show({ components: [], rows: sessionProps().rows.map((row) => ({ ...row, values: [] })) });
        expect(screen.getByText(`${UI}.noComponents`)).toBeInTheDocument();
    });
});
