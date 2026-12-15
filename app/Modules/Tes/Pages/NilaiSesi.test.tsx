import { act, render, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, describe, expect, it, vi } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';
import '@/components/spmb/test-dom';
import { resetPage, router, setPage } from '@/components/spmb/test-inertia';

import { sheetComponents, sheetRows, tNilai } from './nilai/test-fixtures';
import type { SheetRow } from './nilai/types';
import NilaiSesi from './NilaiSesi';

vi.mock('@inertiajs/react', () => import('@/components/spmb/test-inertia'));

const toast = vi.hoisted(() => ({ info: vi.fn(), error: vi.fn(), success: vi.fn() }));
vi.mock('sonner', () => ({ toast }));

function page(overrides: Record<string, unknown> = {}, errors: Record<string, string> = {}) {
    setPage({
        url: '/admin/tes/nilai/sesi/7',
        props: {
            ...sharedProps({ t: tNilai, errors }),
            session: {
                id: 7,
                label: 'Sesi 1',
                day: 'Sabtu, 12 Juni 2027',
                time: '07.30–09.30 WIB',
                room: 'Ruang Mawar',
                editable: true,
            },
            components: sheetComponents,
            rows: sheetRows(),
            counts: { seated: 5, eligible: 3, complete: 1 },
            limits: { noteMax: 255 },
            links: {
                save: '/admin/tes/nilai/sesi/7/simpan',
                back: '/admin/tes/nilai',
                history: '/admin/tes/nilai/riwayat',
                components: null,
            },
            ...overrides,
        },
    });
}

function show(overrides: Record<string, unknown> = {}, errors: Record<string, string> = {}) {
    page(overrides, errors);
    return render(<NilaiSesi />);
}

const box = (name: string) => screen.getByRole('textbox', { name });
const select = (name: string) => screen.getByRole('combobox', { name });

afterEach(() => {
    resetPage();
    vi.clearAllMocks();
});

describe('NilaiSesi page', () => {
    it('shows one row per child with a box per component and the range of a score', () => {
        show();
        expect(box('Akademik untuk Ahmad Fauzi')).toHaveAttribute('inputmode', 'decimal');
        expect(box('Akademik untuk Ahmad Fauzi')).toHaveAttribute('placeholder', '0–100');
        expect(screen.getByText('0 sampai 100')).toBeInTheDocument();
        expect(select("Baca Al-Qur'an untuk Dewi Anggraini")).toHaveValue('B');
        expect(box('Akademik untuk Dewi Anggraini')).toHaveValue('80');
        expect(screen.getByText('Semua perubahan sudah tersimpan.')).toBeInTheDocument();
    });

    it('shuts the rows of children who did not come', () => {
        show();
        const budi = screen.getByRole('row', { name: /Budi Santoso/ });
        const eko = screen.getByRole('row', { name: /Eko Prasetyo/ });

        expect(within(budi).getByText('Tidak hadir')).toBeInTheDocument();
        expect(within(budi).queryByRole('textbox')).toBeNull();
        expect(within(eko).getByText('Belum dicatat hadir')).toBeInTheDocument();
        expect(within(eko).queryByRole('combobox')).toBeNull();
    });

    it('shows an approved score read-only with its status and history', () => {
        show();
        const citra = screen.getByRole('row', { name: /Citra Lestari/ });

        expect(within(citra).queryByRole('textbox', { name: 'Akademik untuk Citra Lestari' })).toBeNull();
        expect(within(citra).getByLabelText('Akademik untuk Citra Lestari')).toHaveTextContent('90');
        expect(within(citra).getByText('Disetujui')).toHaveAttribute('data-tone', 'info');
        expect(within(citra).getByRole('button', { name: 'Riwayat Akademik untuk Citra Lestari' })).toBeInTheDocument();
        expect(box('Catatan untuk Citra Lestari')).toHaveAttribute('readonly');
    });

    it('moves down the column on Enter, skipping shut and approved rows', async () => {
        show();
        await userEvent.click(box('Akademik untuk Ahmad Fauzi'));
        await userEvent.keyboard('85{Enter}');
        expect(box('Akademik untuk Dewi Anggraini')).toHaveFocus();
        await userEvent.keyboard('{Enter}');
        expect(select("Baca Al-Qur'an untuk Ahmad Fauzi")).toHaveFocus();
    });

    it('moves along the row on Tab', async () => {
        show();
        await userEvent.click(box('Akademik untuk Ahmad Fauzi'));
        await userEvent.tab();
        expect(select("Baca Al-Qur'an untuk Ahmad Fauzi")).toHaveFocus();
    });

    it('shows the rule under a wrong score and does not save', async () => {
        show();
        await userEvent.type(box('Akademik untuk Ahmad Fauzi'), '120');

        expect(screen.getByText('Isi angka 0 sampai 100, paling banyak 2 angka di belakang koma.')).toBeInTheDocument();
        expect(box('Akademik untuk Ahmad Fauzi')).toHaveAttribute('aria-invalid', 'true');
        await userEvent.click(screen.getByRole('button', { name: /Simpan draf/ }));
        expect(router.post).not.toHaveBeenCalled();
        expect(toast.error).toHaveBeenCalledWith('Ada 1 isian yang belum sesuai.');
    });

    it('saves only the changed boxes with Ctrl+S and starts over from the saved rows', async () => {
        const { rerender } = show();
        await userEvent.type(box('Akademik untuk Ahmad Fauzi'), '87,5');
        await userEvent.selectOptions(select("Baca Al-Qur'an untuk Ahmad Fauzi"), 'A');
        await userEvent.type(box('Catatan untuk Ahmad Fauzi'), 'Teliti');
        expect(screen.getByText('3 perubahan belum disimpan')).toBeInTheDocument();

        await userEvent.keyboard('{Control>}s{/Control}');
        expect(router.post).toHaveBeenCalledWith(
            '/admin/tes/nilai/sesi/7/simpan',
            { rows: { '10': { '1': { score: '87,5' }, '2': { grade: 'A' }, note: 'Teliti' } } },
            expect.objectContaining({ preserveScroll: true }),
        );

        const options = vi.mocked(router.post).mock.calls[0]![2] as {
            onSuccess: (page: unknown) => void;
            onFinish: () => void;
        };
        const saved: SheetRow[] = sheetRows().map((row) =>
            row.id === 10
                ? {
                      ...row,
                      note: 'Teliti',
                      cells: {
                          '1': { resultId: 40, value: '87.5', status: 'draft', version: 1 },
                          '2': { resultId: 41, value: 'A', status: 'draft', version: 1 },
                      },
                  }
                : row,
        );
        act(() => {
            options.onSuccess({ props: { rows: saved, components: sheetComponents } });
            options.onFinish();
        });
        page({ rows: saved });
        rerender(<NilaiSesi />);
        expect(box('Akademik untuk Ahmad Fauzi')).toHaveValue('87.5');
        expect(screen.getByText('Semua perubahan sudah tersimpan.')).toBeInTheDocument();
    });

    it('says when there is nothing to save', async () => {
        show();
        await userEvent.click(screen.getByRole('button', { name: /Simpan draf/ }));
        expect(router.post).not.toHaveBeenCalled();
        expect(toast.info).toHaveBeenCalledWith('Belum ada perubahan untuk disimpan.');
    });

    it('shows the errors the server sent back', () => {
        show({}, { 'rows.13.1': 'Nilai ini sudah disetujui.' });
        expect(screen.getByText('Nilai ini sudah disetujui.')).toBeInTheDocument();
    });

    it('asks before leaving with unsaved changes', async () => {
        show();
        await userEvent.type(box('Akademik untuk Ahmad Fauzi'), '70');
        expect(router.on).toHaveBeenCalledWith('before', expect.any(Function));
    });

    it('shows an empty state without participants', () => {
        show({ rows: [] });
        expect(screen.getByText('Belum ada peserta di sesi ini')).toBeInTheDocument();
    });
});
