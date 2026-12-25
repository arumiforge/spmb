import { router } from '@inertiajs/react';
import { screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, describe, expect, it, vi } from 'vitest';

import '@/components/spmb/test-dom';
import { renderPage, sharedProps } from '@/test/inertia';

import { componentRow } from './nilai/test-fixtures';
import type { NilaiKomponenProps } from './nilai/types';
import NilaiKomponen from './NilaiKomponen';

const UI = 'NilaiKomponen.ui';

const props = (overrides: Partial<NilaiKomponenProps> = {}): NilaiKomponenProps => ({
    title: 'Komponen Nilai',
    description: 'Atur apa saja yang dinilai.',
    breadcrumbs: [{ label: 'Komponen Nilai' }],
    year: { id: 3, name: '2027/2028' },
    years: [{ id: 3, name: '2027/2028', current: true, url: '/pengaturan/nilai?tahun=3' }],
    components: [
        componentRow(),
        componentRow({ id: 2, name: 'Baca tulis', kind: 'grade', options: ['A', 'B'], weight: '', used: true }),
    ],
    limits: { name: 80, code: 30, option: 10, optionsMin: 2, optionsMax: 10 },
    actions: { store: '/pengaturan/nilai/tambah?tahun=3', reorder: '/pengaturan/nilai/urutkan?tahun=3' },
    ...overrides,
});

const show = (overrides: Partial<NilaiKomponenProps> = {}) =>
    renderPage('Tes/NilaiKomponen', NilaiKomponen, { ...sharedProps(), ...props(overrides) });

afterEach(() => vi.restoreAllMocks());

describe('Tes/NilaiKomponen', () => {
    it('offers to delete an unused component only', async () => {
        const user = userEvent.setup();
        const remove = vi.spyOn(router, 'delete').mockImplementation(() => undefined);
        await show();

        const used = screen.getByRole('article', { name: 'Baca tulis' });
        expect(within(used).queryByRole('button', { name: /ui\.delete/ })).toBeNull();
        expect(within(used).getByText('A, B')).toBeInTheDocument();

        await user.click(screen.getByRole('button', { name: `${UI}.delete Akademik` }));
        await user.click(within(screen.getByRole('alertdialog')).getByRole('button', { name: `${UI}.delete` }));
        expect(remove).toHaveBeenCalledWith('/pengaturan/nilai/1', expect.anything());
    });

    it('switches a component off with the state it should get', async () => {
        const user = userEvent.setup();
        const post = vi.spyOn(router, 'post').mockImplementation(() => undefined);
        await show();

        await user.click(screen.getByRole('button', { name: `${UI}.deactivate Akademik` }));
        expect(post).toHaveBeenCalledWith('/pengaturan/nilai/1/aktif', { active: false }, expect.anything());
    });

    it('fills in the code from the name and asks for the choices of a grade', async () => {
        const user = userEvent.setup();
        await show({ components: [] });

        await user.click(screen.getByRole('button', { name: `${UI}.add` }));
        const dialog = within(screen.getByRole('dialog'));
        await user.type(dialog.getByRole('textbox', { name: /form\.name/ }), 'Baca tulis');
        const code = dialog.getByRole('textbox', { name: /form\.code/ });
        expect(code).toHaveValue('baca-tulis');

        await user.clear(code);
        await user.type(code, 'bt');
        await user.type(dialog.getByRole('textbox', { name: /form\.name/ }), ' lanjut');
        expect(code).toHaveValue('bt');

        expect(dialog.getByRole('textbox', { name: /form\.max/ })).toHaveValue('100');
        await user.click(dialog.getByRole('radio', { name: /form\.kindGrade/ }));
        expect(dialog.getByRole('textbox', { name: /form\.options/ })).toBeInTheDocument();
        expect(dialog.queryByRole('textbox', { name: /form\.(max|weight)/ })).toBeNull();
    });

    it('says that the kind and range of a used component are fixed', async () => {
        const user = userEvent.setup();
        await show();

        await user.click(screen.getByRole('button', { name: `${UI}.edit Baca tulis` }));
        const dialog = within(screen.getByRole('dialog'));
        expect(dialog.getByText(`${UI}.form.usedNote`)).toBeInTheDocument();
        expect(dialog.queryByRole('radio')).toBeNull();
        expect(dialog.getByRole('textbox', { name: /form\.name/ })).toHaveValue('Baca tulis');
    });

    it('explains an empty list and a school without a year', async () => {
        const { unmount } = await show({ components: [] });
        expect(screen.getByText(`${UI}.emptyTitle`)).toBeInTheDocument();
        unmount();

        await show({ year: null, years: [], components: [] });
        expect(screen.getByText(`${UI}.noYearTitle`)).toBeInTheDocument();
        expect(screen.queryByRole('button', { name: `${UI}.add` })).toBeNull();
    });
});
