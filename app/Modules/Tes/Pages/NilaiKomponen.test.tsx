import { render, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, describe, expect, it, vi } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';
import '@/components/spmb/test-dom';
import { resetPage, router, setPage } from '@/components/spmb/test-inertia';

import { codeFromName } from './nilai/component-schema';
import { tNilai } from './nilai/test-fixtures';
import type { ComponentRow } from './nilai/types';
import NilaiKomponen from './NilaiKomponen';

vi.mock('@inertiajs/react', () => import('@/components/spmb/test-inertia'));

const component = (overrides: Partial<ComponentRow> = {}): ComponentRow => ({
    id: 1,
    code: 'akademik',
    name: 'Akademik',
    kind: 'score',
    min: '0',
    max: '100',
    weight: '2',
    options: [],
    active: true,
    results: 0,
    links: {
        update: '/admin/pengaturan/nilai/1/ubah',
        toggle: '/admin/pengaturan/nilai/1/aktif',
        delete: '/admin/pengaturan/nilai/1/hapus',
    },
    ...overrides,
});

const quran = component({
    id: 2,
    code: 'baca-quran',
    name: "Baca Al-Qur'an",
    kind: 'grade',
    min: '',
    max: '',
    weight: '',
    options: ['A', 'B', 'C', 'D'],
    results: 4,
    links: { update: '/admin/pengaturan/nilai/2/ubah', toggle: '/admin/pengaturan/nilai/2/aktif', delete: null },
});

function show(overrides: Record<string, unknown> = {}) {
    setPage({
        url: '/admin/pengaturan/nilai',
        props: {
            ...sharedProps({ t: tNilai }),
            year: { id: 3, code: '2027/2028', current: true },
            years: [{ value: '3', label: '2027/2028 (tahun berjalan)' }],
            components: [component(), quran],
            limits: {
                codeMax: 30,
                nameMax: 80,
                valueMin: -9999.99,
                valueMax: 9999.99,
                weightMax: 999.99,
                optionsMin: 2,
                optionsMax: 10,
                optionLength: 10,
            },
            links: {
                index: '/admin/pengaturan/nilai',
                create: '/admin/pengaturan/nilai/tambah',
                order: '/admin/pengaturan/nilai/urutkan',
            },
            ...overrides,
        },
    });
    render(<NilaiKomponen />);
}

afterEach(() => {
    resetPage();
    vi.clearAllMocks();
});

describe('NilaiKomponen page', () => {
    it('lists the components in order with their rules', () => {
        show();
        expect(screen.getByText('Akademik')).toBeInTheDocument();
        expect(screen.getByText(/0 sampai 100 · bobot 2/)).toBeInTheDocument();
        expect(screen.getByText(/A \/ B \/ C \/ D/)).toBeInTheDocument();
    });

    it('switches a component off from its menu and hides delete once it has scores', async () => {
        show();
        await userEvent.click(screen.getByRole('button', { name: "Pilihan untuk Baca Al-Qur'an" }));
        expect(screen.queryByRole('menuitem', { name: 'Hapus' })).toBeNull();
        await userEvent.click(screen.getByRole('menuitem', { name: 'Jangan dipakai' }));
        expect(router.post).toHaveBeenCalledWith(
            '/admin/pengaturan/nilai/2/aktif',
            { aktif: '0' },
            { preserveScroll: true },
        );
    });

    it('adds a score component with the code made from the name', async () => {
        show();
        await userEvent.click(screen.getByRole('button', { name: /Tambah komponen/ }));
        const dialog = screen.getByRole('dialog', { name: 'Tambah komponen nilai' });

        await userEvent.type(within(dialog).getByLabelText(/Nama komponen/), 'Tes Lisan');
        expect(within(dialog).getByLabelText(/Kode/)).toHaveValue('tes-lisan');
        await userEvent.click(within(dialog).getByRole('button', { name: /Simpan/ }));
        expect(router.visit).toHaveBeenCalledWith(
            '/admin/pengaturan/nilai/tambah',
            expect.objectContaining({
                method: 'post',
                data: expect.objectContaining({
                    name: 'Tes Lisan',
                    code: 'tes-lisan',
                    kind: 'score',
                    min_score: '0',
                    max_score: '100',
                    is_active: '1',
                    tahun: 3,
                }),
            }),
        );
    });

    it('refuses a taken code and a range upside down', async () => {
        show();
        await userEvent.click(screen.getByRole('button', { name: /Tambah komponen/ }));
        const dialog = screen.getByRole('dialog', { name: 'Tambah komponen nilai' });

        await userEvent.type(within(dialog).getByLabelText(/Nama komponen/), 'Akademik');
        await userEvent.clear(within(dialog).getByLabelText(/Nilai terendah/));
        await userEvent.type(within(dialog).getByLabelText(/Nilai terendah/), '100');
        await userEvent.click(within(dialog).getByRole('button', { name: /Simpan/ }));

        expect(
            await within(dialog).findByText('Kode ini sudah dipakai komponen lain di tahun ajaran ini.'),
        ).toBeInTheDocument();
        expect(within(dialog).getByText('Nilai tertinggi harus lebih besar dari nilai terendah.')).toBeInTheDocument();
        expect(router.visit).not.toHaveBeenCalled();
    });

    it('locks kind and options of a component that has scores', async () => {
        show();
        await userEvent.click(screen.getByRole('button', { name: "Pilihan untuk Baca Al-Qur'an" }));
        await userEvent.click(screen.getByRole('menuitem', { name: 'Ubah' }));
        const dialog = screen.getByRole('dialog', { name: "Ubah komponen Baca Al-Qur'an" });

        expect(within(dialog).getByText('Komponen ini sudah punya nilai.')).toBeInTheDocument();
        expect(within(dialog).getByLabelText(/Pilihan huruf/)).toBeDisabled();
        expect(within(dialog).getByLabelText(/Pilihan huruf/)).toHaveValue('A, B, C, D');
    });

    it('shows the empty state', () => {
        show({ components: [] });
        expect(screen.getByText('Belum ada komponen nilai')).toBeInTheDocument();
    });

    it('makes codes from names', () => {
        expect(codeFromName("Baca Al-Qur'an", 30)).toBe('baca-al-quran');
        expect(codeFromName('  Tes   Lisan 2 ', 30)).toBe('tes-lisan-2');
    });
});
