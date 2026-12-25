import { router } from '@inertiajs/react';
import { act, fireEvent, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, describe, expect, it, vi } from 'vitest';

import '@/components/spmb/test-dom';
import { renderPage, sharedProps } from '@/test/inertia';

import { akademik, baca, cell, sheetRow } from './nilai/test-fixtures';
import type { NilaiSesiProps } from './nilai/types';
import NilaiSesi from './NilaiSesi';

const texts = {
    NilaiIsi: {
        ui: {
            cellFor: '{component} untuk {name}',
            noteFor: 'Catatan untuk {name}',
            unsaved: '{n} perubahan belum disimpan',
            allSaved: 'Semua perubahan sudah tersimpan.',
            nothingToSave: 'Belum ada perubahan.',
            save: 'Simpan draf',
            history: {
                for: 'Riwayat {component} untuk {name}',
                by: 'oleh {name}',
                failed: 'Riwayat belum bisa dimuat.',
            },
        },
    },
};

const SAVE = '/admin/tes/nilai/sesi/7/simpan';

const show = (overrides: Partial<NilaiSesiProps> = {}, extra: Record<string, unknown> = {}) =>
    renderPage('Tes/NilaiSesi', NilaiSesi, {
        ...sharedProps({ t: texts }),
        title: 'Nilai Sesi 1',
        description: '',
        breadcrumbs: [{ label: 'Nilai Sesi 1' }],
        otherYear: null,
        components: [akademik, baca],
        rows: [
            sheetRow({ cells: { 1: cell('80'), 2: cell() } }),
            sheetRow({ id: 12, seat: 2, name: 'Citra' }),
            sheetRow({ id: 13, seat: 3, name: 'Dewi', attendance: 'absent', canEnter: false }),
            sheetRow({
                id: 14,
                seat: 4,
                name: 'Eko',
                note: 'Sudah dicek',
                noteLocked: true,
                cells: { 1: cell('90', 'approved'), 2: cell() },
            }),
        ],
        counts: { seated: 4, eligible: 3, complete: 0 },
        limits: { note: 255 },
        actions: { save: SAVE },
        links: { back: '/admin/tes/nilai' },
        ...overrides,
        ...extra,
    });

const box = (name: string) => screen.getByRole('textbox', { name });

afterEach(() => {
    vi.restoreAllMocks();
    vi.unstubAllGlobals();
});

describe('Tes/NilaiSesi', () => {
    it('opens boxes only for who came and what is still a draft', async () => {
        await show();

        expect(box('Akademik untuk Budi')).toHaveValue('80');
        expect(screen.getByRole('combobox', { name: 'Baca tulis untuk Budi' })).toBeInTheDocument();
        expect(screen.queryByRole('textbox', { name: /Dewi/ })).toBeNull();
        expect(screen.getByText('NilaiIsi.ui.absent')).toBeInTheDocument();
        expect(screen.queryByRole('textbox', { name: 'Akademik untuk Eko' })).toBeNull();
        expect(screen.queryByRole('textbox', { name: 'Catatan untuk Eko' })).toBeNull();
        expect(screen.getByRole('combobox', { name: 'Baca tulis untuk Eko' })).toBeInTheDocument();
        expect(screen.getByText('Sudah dicek')).toBeInTheDocument();
    });

    it('counts what is not saved and sends only that, also with Ctrl+S', async () => {
        const user = userEvent.setup();
        const post = vi.spyOn(router, 'post').mockImplementation(() => undefined);
        await show();
        const state = screen.getByRole('status');
        expect(state).toHaveTextContent('Semua perubahan sudah tersimpan.');

        await user.click(screen.getByRole('button', { name: 'Simpan draf' }));
        expect(state).toHaveTextContent('Belum ada perubahan.');
        expect(post).not.toHaveBeenCalled();

        await user.type(box('Akademik untuk Citra'), '87,5');
        await user.selectOptions(screen.getByRole('combobox', { name: 'Baca tulis untuk Citra' }), 'B');
        await user.type(box('Catatan untuk Budi'), 'Baik');
        expect(state).toHaveTextContent('3 perubahan belum disimpan');

        await user.keyboard('{Control>}s{/Control}');
        expect(post).toHaveBeenCalledWith(
            SAVE,
            { rows: { 11: { note: 'Baik' }, 12: { values: { 1: '87,5', 2: 'B' } } } },
            expect.objectContaining({ preserveState: true }),
        );
    });

    it('goes to the next participant with Enter, past the shut rows', async () => {
        const user = userEvent.setup();
        await show();

        await user.click(box('Akademik untuk Budi'));
        await user.keyboard('{Enter}');
        expect(box('Akademik untuk Citra')).toHaveFocus();
        await user.keyboard('{Enter}');
        expect(screen.getByRole('combobox', { name: 'Baca tulis untuk Budi' })).toHaveFocus();

        await user.click(box('Catatan untuk Budi'));
        await user.keyboard('{Enter}');
        expect(box('Catatan untuk Citra')).toHaveFocus();
    });

    it('goes from box to box with Tab, not to the history buttons', async () => {
        const user = userEvent.setup();
        await show();

        await user.click(box('Akademik untuk Budi'));
        await user.tab();
        expect(screen.getByRole('combobox', { name: 'Baca tulis untuk Budi' })).toHaveFocus();
    });

    it('shows each message at its box until the box is changed', async () => {
        const user = userEvent.setup();
        await show(
            {},
            {
                errors: {
                    'rows.12.values.1': 'Isi angka 0 sampai 100.',
                    'rows.13.values.1': 'Tidak hadir, jadi tidak bisa diisi.',
                    'rows.99': 'Peserta sudah pindah sesi.',
                },
            },
        );

        const citra = box('Akademik untuk Citra');
        expect(citra).toBeInvalid();
        expect(citra).toHaveAccessibleDescription('Isi angka 0 sampai 100.');
        expect(screen.getByText('Tidak hadir, jadi tidak bisa diisi.')).toBeInTheDocument();
        expect(screen.getByRole('alert')).toHaveTextContent('Peserta sudah pindah sesi.');

        await user.type(citra, '9');
        expect(citra).toBeValid();
    });

    it('opens the history of a value with Alt+R', async () => {
        const user = userEvent.setup();
        const versions = [
            {
                version: 2,
                value: '80',
                status: 'draft',
                note: null,
                reason: null,
                by: 'Rina',
                at: '10 Maret 2027, 09:00',
            },
            {
                version: 1,
                value: null,
                status: 'draft',
                note: null,
                reason: null,
                by: null,
                at: '10 Maret 2027, 08:00',
            },
        ];
        const get = vi.fn(() => Promise.resolve(new Response(JSON.stringify({ versions }))));
        vi.stubGlobal('fetch', get);
        await show();

        await user.click(box('Akademik untuk Budi'));
        await user.keyboard('{Alt>}r{/Alt}');

        expect(await screen.findByText('10 Maret 2027, 09:00 · oleh Rina')).toBeInTheDocument();
        expect(screen.getByRole('dialog', { name: 'Riwayat Akademik untuk Budi' })).toBeInTheDocument();
        expect(screen.getByText('NilaiIsi.ui.history.cleared')).toBeInTheDocument();
        expect(get).toHaveBeenCalledWith('/admin/tes/nilai/riwayat/1', expect.anything());
    });

    it('says so when the history cannot be loaded', async () => {
        const user = userEvent.setup();
        vi.stubGlobal('fetch', () => Promise.resolve(new Response('', { status: 404 })));
        await show();

        await user.click(screen.getByRole('button', { name: 'Riwayat Akademik untuk Budi' }));
        expect(await screen.findByRole('alert')).toHaveTextContent('Riwayat belum bisa dimuat.');
    });

    it('asks before leaving with unsaved values only', async () => {
        const user = userEvent.setup();
        const ask = vi.spyOn(window, 'confirm').mockReturnValue(false);
        await show();
        const leave = () => {
            const event = new Event('beforeunload', { cancelable: true });
            act(() => void window.dispatchEvent(event));

            return event.defaultPrevented;
        };

        expect(leave()).toBe(false);
        await user.type(box('Akademik untuk Citra'), '9');
        expect(leave()).toBe(true);

        fireEvent.click(screen.getByRole('link', { name: 'NilaiIsi.ui.back' }));
        expect(ask).toHaveBeenCalledWith('NilaiIsi.ui.leave');
    });

    it('becomes cards on a phone, with the same boxes', async () => {
        vi.stubGlobal('innerWidth', 360);
        vi.stubGlobal('matchMedia', () => ({
            matches: true,
            addEventListener: () => undefined,
            removeEventListener: () => undefined,
        }));
        await show();

        expect(screen.queryByRole('table')).toBeNull();
        expect(box('Akademik untuk Budi')).toHaveValue('80');
        expect(box('Catatan untuk Citra')).toBeInTheDocument();
    });

    it('has nothing to fill in without components or applicants', async () => {
        const { unmount } = await show({ components: [] });
        expect(screen.getByRole('alert')).toHaveTextContent('NilaiIsi.ui.noComponents');
        expect(screen.queryByRole('button', { name: 'Simpan draf' })).toBeNull();
        unmount();

        await show({ rows: [], otherYear: '2026/2027' });
        expect(screen.getByText('NilaiIsi.ui.rosterEmptyTitle')).toBeInTheDocument();
        expect(screen.getByText('NilaiIsi.ui.otherYear')).toBeInTheDocument();
    });
});
