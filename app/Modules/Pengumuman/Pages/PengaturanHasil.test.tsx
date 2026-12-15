import { render, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import '@/components/spmb/test-dom';
import { resetPage, router, setPage } from '@/components/spmb/test-inertia';

import PengaturanHasil, { type PengaturanHasilProps } from './PengaturanHasil';

vi.mock('@inertiajs/react', () => import('@/components/spmb/test-inertia'));

const t = {
    HasilSeleksi: {
        settings: {
            label: 'Nama hasil',
            code: 'Kode',
            placed: 'Perlu kelas',
            usedCount: 'Dipakai {0} hasil',
            unused: 'Belum dipakai',
            remove: 'Hapus',
            removeFor: 'Hapus pilihan {0}',
            add: 'Tambah Pilihan Hasil',
            resultNote: 'Catatan',
            save: 'Simpan Pengaturan',
            needOne: 'Isi minimal satu pilihan hasil.',
            codeInvalid: 'Kode memakai huruf kecil, angka, atau garis bawah, diawali huruf, 2 sampai {0} karakter.',
            codeTaken: 'Kode ini sudah dipakai pilihan lain.',
            labelRequired: 'Isi nama hasil.',
            noteTooLong: 'Catatan paling banyak {0} huruf.',
        },
    },
};

const links = { action: '/admin/pengaturan/hasil-seleksi', results: '/admin/hasil-seleksi' };

const show = (props: Partial<PengaturanHasilProps> = {}) =>
    setPage({
        props: {
            t,
            outcomes: [
                { code: 'diterima', label: 'Diterima', placed: true, used: 3 },
                { code: 'cadangan', label: 'Cadangan', placed: false, used: 0 },
            ],
            resultNote: 'Simpan halaman ini.',
            limits: { code: 20, label: 40, note: 300, rows: 12 },
            links,
            ...props,
        } as never,
    });

beforeEach(() => router.post.mockReset());
afterEach(() => resetPage());

describe('Pengumuman/PengaturanHasil', () => {
    it('shows each outcome with its usage; one in use cannot be removed and codes are fixed', () => {
        show();
        render(<PengaturanHasil />);

        const used = document.querySelector('[data-outcome="diterima"]') as HTMLElement;
        expect(used).toHaveTextContent('Dipakai 3 hasil');
        expect(within(used).getByRole('button', { name: 'Hapus pilihan Diterima' })).toBeDisabled();
        expect(within(used).getByLabelText('Kode')).toHaveAttribute('readonly');

        const unused = document.querySelector('[data-outcome="cadangan"]') as HTMLElement;
        expect(unused).toHaveTextContent('Belum dipakai');
        expect(within(unused).getByRole('button', { name: 'Hapus pilihan Cadangan' })).toBeEnabled();
    });

    it('adds an outcome whose code follows its label, renames one and saves', async () => {
        const user = userEvent.setup();
        show();
        render(<PengaturanHasil />);

        const first = document.querySelector('[data-outcome="diterima"]') as HTMLElement;
        await user.clear(within(first).getByLabelText('Nama hasil'));
        await user.type(within(first).getByLabelText('Nama hasil'), 'Lulus Seleksi');

        await user.click(screen.getByTestId('hasil-settings-add'));
        const labels = screen.getAllByLabelText('Nama hasil');
        await user.type(labels[2]!, 'Diterima Bersyarat');
        expect(screen.getAllByLabelText('Kode')[2]).toHaveValue('diterima_bersyarat');
        await user.click(screen.getAllByRole('checkbox', { name: 'Perlu kelas' })[2]!);

        await user.click(screen.getByRole('button', { name: 'Hapus pilihan Cadangan' }));
        await user.click(screen.getByTestId('hasil-settings-save'));

        expect(router.post).toHaveBeenCalledWith(
            links.action,
            {
                outcomes: [
                    { code: 'diterima', label: 'Lulus Seleksi', placed: '1' },
                    { code: 'diterima_bersyarat', label: 'Diterima Bersyarat', placed: '1' },
                ],
                resultNote: 'Simpan halaman ini.',
            },
            expect.anything(),
        );
    });

    it('checks the form before sending it', async () => {
        const user = userEvent.setup();
        show();
        render(<PengaturanHasil />);

        await user.click(screen.getByTestId('hasil-settings-add'));
        await user.type(screen.getAllByLabelText('Kode')[2]!, 'cadangan');
        await user.click(screen.getByTestId('hasil-settings-save'));

        expect(screen.getByText('Kode ini sudah dipakai pilihan lain.')).toBeInTheDocument();
        expect(screen.getByText('Isi nama hasil.')).toBeInTheDocument();
        expect(router.post).not.toHaveBeenCalled();
    });

    it('shows the errors the server sends back', () => {
        show({ errors: { 'outcomes.1.label': 'Nama hasil paling banyak 40 huruf.' } } as never);
        render(<PengaturanHasil />);

        expect(screen.getByRole('alert')).toHaveTextContent('Nama hasil paling banyak 40 huruf.');
    });
});
