import { render, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import '@/components/spmb/test-dom';
import { resetPage, router, setPage } from '@/components/spmb/test-inertia';

import PengaturanWawancara, { type PengaturanWawancaraProps } from './PengaturanWawancara';

vi.mock('@inertiajs/react', () => import('@/components/spmb/test-inertia'));

const t = {
    Wawancara: {
        settings: {
            label: 'Nama pilihan',
            min: 'Dari (Rp)',
            max: 'Sampai (Rp)',
            active: 'Dipakai',
            inactive: 'Tidak dipakai',
            usedCount: 'Dipakai di {0} wawancara',
            unused: 'Belum dipakai',
            add: 'Tambah pilihan',
            remove: 'Hapus',
            removeFor: 'Hapus pilihan {0}',
            save: 'Simpan {0}',
            empty: 'Belum ada pilihan.',
            labelRequired: 'Isi nama pilihan.',
            labelTaken: 'Nama pilihan ini sudah ada.',
            amountInvalid: 'Tulis angka saja, misalnya 2500000.',
            rangeInvalid: 'Batas bawah tidak boleh lebih besar dari batas atas.',
        },
    },
};

const action = '/admin/pengaturan/wawancara';

const show = (props: Partial<PengaturanWawancaraProps> = {}) =>
    setPage({
        props: {
            t,
            lists: [
                {
                    key: 'pekerjaan',
                    title: 'Pekerjaan',
                    help: 'Pilihan pekerjaan.',
                    hasAmounts: false,
                    rows: [
                        { id: 1, label: 'Petani', min: null, max: null, active: true, used: 4 },
                        { id: 2, label: 'Nelayan', min: null, max: null, active: true, used: 0 },
                    ],
                },
                { key: 'pendidikan', title: 'Pendidikan', help: 'Pilihan pendidikan.', hasAmounts: false, rows: [] },
                {
                    key: 'penghasilan',
                    title: 'Rentang penghasilan',
                    help: 'Per bulan.',
                    hasAmounts: true,
                    rows: [{ id: 9, label: 'Di bawah Rp1 juta', min: null, max: '1000000', active: true, used: 0 }],
                },
            ],
            errorList: null,
            limits: { label: 80, rows: 100, amount: 999_999_999_999 },
            links: { action },
            ...props,
        } as never,
    });

const list = (key: string) => document.querySelector<HTMLElement>(`[data-list="${key}"]`)!;
const row = (id: number) => document.querySelector<HTMLElement>(`[data-row="${id}"]`)!;

beforeEach(() => router.post.mockReset());
afterEach(() => resetPage());

describe('DaftarUlang/PengaturanWawancara', () => {
    it('shows each list; a row in use cannot be removed', () => {
        show();
        render(<PengaturanWawancara />);

        expect(row(1)).toHaveTextContent('Dipakai di 4 wawancara');
        expect(within(row(1)).getByRole('button', { name: 'Hapus pilihan Petani' })).toBeDisabled();
        expect(within(row(2)).getByRole('button', { name: 'Hapus pilihan Nelayan' })).toBeEnabled();
        expect(within(list('pendidikan')).getByText('Belum ada pilihan.')).toBeInTheDocument();
        expect(within(list('pekerjaan')).queryByLabelText('Dari (Rp)')).not.toBeInTheDocument();
        expect(within(row(9)).getByLabelText('Sampai (Rp)')).toHaveValue('1000000');
    });

    it('renames, reorders, switches off, removes and adds, then saves one list', async () => {
        const user = userEvent.setup();
        show();
        render(<PengaturanWawancara />);

        const petani = within(row(1)).getByLabelText('Nama pilihan');
        await user.clear(petani);
        await user.type(petani, 'Petani / pekebun');
        await user.click(within(row(1)).getByRole('switch'));
        await user.click(within(row(2)).getByRole('button', { name: /Pindah ke atas: Nelayan/ }));

        await user.click(screen.getByTestId('daftar-pekerjaan-add'));
        await user.type(within(row('baru' as never)).getByLabelText('Nama pilihan'), 'Guru');
        await user.click(within(row(2)).getByRole('button', { name: 'Hapus pilihan Nelayan' }));
        await user.click(screen.getByTestId('daftar-pekerjaan-save'));

        expect(router.post).toHaveBeenCalledWith(
            action,
            {
                list: 'pekerjaan',
                rows: [
                    { id: '1', label: 'Petani / pekebun', active: '0' },
                    { label: 'Guru', active: '1' },
                ],
            },
            expect.objectContaining({ preserveScroll: true }),
        );
    });

    it('sends income band amounts and checks them first', async () => {
        const user = userEvent.setup();
        show();
        render(<PengaturanWawancara />);

        await user.type(within(row(9)).getByLabelText('Dari (Rp)'), '2.000.000');
        await user.click(screen.getByTestId('daftar-penghasilan-save'));
        expect(within(row(9)).getByRole('alert')).toHaveTextContent('Batas bawah tidak boleh lebih besar');
        expect(router.post).not.toHaveBeenCalled();

        await user.clear(within(row(9)).getByLabelText('Dari (Rp)'));
        await user.type(within(row(9)).getByLabelText('Dari (Rp)'), '500000');
        await user.click(screen.getByTestId('daftar-penghasilan-save'));
        expect(router.post).toHaveBeenCalledWith(
            action,
            {
                list: 'penghasilan',
                rows: [{ id: '9', label: 'Di bawah Rp1 juta', min: '500000', max: '1000000', active: '1' }],
            },
            expect.anything(),
        );
    });

    it('checks empty and repeated names before sending', async () => {
        const user = userEvent.setup();
        show();
        render(<PengaturanWawancara />);

        await user.click(screen.getByTestId('daftar-pekerjaan-add'));
        await user.click(screen.getByTestId('daftar-pekerjaan-save'));
        expect(within(list('pekerjaan')).getByText('Isi nama pilihan.')).toBeInTheDocument();

        await user.type(within(row('baru' as never)).getByLabelText('Nama pilihan'), 'petani');
        await user.click(screen.getByTestId('daftar-pekerjaan-save'));
        expect(within(list('pekerjaan')).getByText('Nama pilihan ini sudah ada.')).toBeInTheDocument();
        expect(router.post).not.toHaveBeenCalled();
    });

    it('shows server errors only under the list they belong to', () => {
        show({ errorList: 'penghasilan', errors: { 'rows.0.label': 'Nama pilihan paling banyak 80 huruf.' } } as never);
        render(<PengaturanWawancara />);

        expect(within(list('penghasilan')).getByRole('alert')).toHaveTextContent('paling banyak 80 huruf');
        expect(within(list('pekerjaan')).queryByRole('alert')).not.toBeInTheDocument();
    });
});
