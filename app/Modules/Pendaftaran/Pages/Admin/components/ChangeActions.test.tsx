import { render, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';
import '@/components/spmb/test-dom';
import { resetPage, router, setPage } from '@/components/spmb/test-inertia';

import type { AdminChanges } from '../types';
import { ChangeActions } from './ChangeActions';

vi.mock('@inertiajs/react', () => import('@/components/spmb/test-inertia'));

const t = {
    PendaftarForm: {
        errors: {
            reason: 'Tuliskan alasannya.',
            class: 'Pilih kelas dari daftar.',
            cancelNote: 'Tuliskan alasan pembatalan.',
        },
        changes: {
            edit: 'Ubah Data',
            class: 'Pindah Kelas',
            classTitle: 'Pindah kelas',
            classCurrent: 'Kelas sekarang',
            classNew: 'Kelas baru',
            wave: 'Pindah Gelombang',
            status: 'Ubah Status',
            statusNew: 'Status baru',
            statusConfirm: 'Ubah status menjadi "{0}"?',
            note: 'Catatan',
            reason: 'Alasan',
            save: 'Simpan',
            cancel: 'Batal',
            delete: 'Hapus',
            deleteTitle: 'Hapus pendaftar {0}?',
            deleteReason: 'Alasan menghapus',
            deleteConfirm: 'Hapus Pendaftar',
        },
    },
};

const all: AdminChanges = {
    editUrl: '/admin/pendaftar/5/ubah',
    classChange: {
        action: '/admin/pendaftar/5/kelas',
        current: '1',
        options: [
            { value: '1', label: 'Kelas Reguler' },
            { value: '2', label: 'Kelas Tahfidz' },
        ],
    },
    waveChange: {
        action: '/admin/pendaftar/5/gelombang',
        current: '6',
        options: [
            { value: '6', label: 'Gelombang 1 (Dibuka)' },
            { value: '7', label: 'Gelombang 2 (Belum dibuka)' },
        ],
    },
    statusChange: {
        action: '/admin/pendaftar/5/status',
        current: 'registered',
        options: [
            { value: 'registered', label: 'Terdaftar' },
            { value: 'verified', label: 'Sudah diperiksa' },
            { value: 'cancelled', label: 'Dibatalkan' },
        ],
    },
    deleteAction: '/admin/pendaftar/5/hapus',
};

const none: AdminChanges = {
    editUrl: null,
    classChange: null,
    waveChange: null,
    statusChange: null,
    deleteAction: null,
};

const posted = () => router.post.mock.calls.at(-1) as [string, Record<string, unknown>, Record<string, unknown>];

beforeEach(() => {
    router.post.mockReset();
    setPage({ props: sharedProps({ t }) });
});
afterEach(() => resetPage());

describe('ChangeActions', () => {
    it('shows only the allowed buttons', () => {
        const { container, rerender } = render(<ChangeActions changes={none} />);
        expect(container).toBeEmptyDOMElement();

        rerender(<ChangeActions changes={{ ...all, deleteAction: null, waveChange: null }} />);
        expect(screen.getByRole('link', { name: /Ubah Data/ })).toHaveAttribute('href', '/admin/pendaftar/5/ubah');
        expect(screen.getByRole('button', { name: /Pindah Kelas/ })).toBeInTheDocument();
        expect(screen.getByRole('button', { name: /Ubah Status/ })).toBeInTheDocument();
        expect(screen.queryByRole('button', { name: /Pindah Gelombang/ })).not.toBeInTheDocument();
        expect(screen.queryByRole('button', { name: /Hapus/ })).not.toBeInTheDocument();
    });

    it('moves to another class only with a reason', async () => {
        const user = userEvent.setup();
        render(<ChangeActions changes={all} />);

        await user.click(screen.getByRole('button', { name: /Pindah Kelas/ }));
        const dialog = await screen.findByRole('dialog', { name: 'Pindah kelas' });
        expect(within(dialog).getByText('Kelas Reguler')).toBeInTheDocument();

        await user.click(within(dialog).getByRole('button', { name: 'Simpan' }));
        expect(await within(dialog).findByText('Tuliskan alasannya.')).toBeInTheDocument();
        expect(within(dialog).getByText('Pilih kelas dari daftar.')).toBeInTheDocument();
        expect(router.post).not.toHaveBeenCalled();

        await user.click(within(dialog).getByRole('combobox', { name: /Kelas baru/ }));
        expect(screen.queryByRole('option', { name: 'Kelas Reguler' })).not.toBeInTheDocument();
        await user.click(await screen.findByRole('option', { name: 'Kelas Tahfidz' }));
        await user.type(within(dialog).getByLabelText(/Alasan/), 'Orang tua memilih Tahfidz');
        await user.click(within(dialog).getByRole('button', { name: 'Simpan' }));

        const [url, data] = posted();
        expect(url).toBe('/admin/pendaftar/5/kelas');
        expect(data).toEqual({ class_type_id: '2', reason: 'Orang tua memilih Tahfidz' });
    });

    it('needs a note to cancel and asks before changing the status', async () => {
        const user = userEvent.setup();
        render(<ChangeActions changes={all} />);

        await user.click(screen.getByRole('button', { name: /Ubah Status/ }));
        const dialog = await screen.findByRole('dialog');
        await user.click(within(dialog).getByRole('combobox', { name: /Status baru/ }));
        await user.click(await screen.findByRole('option', { name: 'Dibatalkan' }));
        await user.click(within(dialog).getByRole('button', { name: 'Simpan' }));
        expect(await within(dialog).findByText('Tuliskan alasan pembatalan.')).toBeInTheDocument();

        await user.type(within(dialog).getByLabelText(/Catatan/), 'Pindah sekolah');
        await user.click(within(dialog).getByRole('button', { name: 'Simpan' }));
        const confirm = await screen.findByRole('alertdialog', { name: 'Ubah status menjadi "Dibatalkan"?' });
        expect(router.post).not.toHaveBeenCalled();

        await user.click(within(confirm).getByRole('button', { name: 'Simpan' }));
        const [url, data] = posted();
        expect(url).toBe('/admin/pendaftar/5/status');
        expect(data).toEqual({ status: 'cancelled', note: 'Pindah sekolah' });
    });

    it('deletes with a reason', async () => {
        const user = userEvent.setup();
        render(<ChangeActions changes={all} name="Ahmad Fauzi" />);

        await user.click(screen.getByRole('button', { name: /Hapus/ }));
        const dialog = await screen.findByRole('dialog', { name: 'Hapus pendaftar Ahmad Fauzi?' });
        await user.click(within(dialog).getByRole('button', { name: 'Hapus Pendaftar' }));
        expect(await within(dialog).findByText('Tuliskan alasannya.')).toBeInTheDocument();

        await user.type(within(dialog).getByLabelText(/Alasan menghapus/), 'Data dobel');
        await user.click(within(dialog).getByRole('button', { name: 'Hapus Pendaftar' }));
        expect(posted()[0]).toBe('/admin/pendaftar/5/hapus');
        expect(posted()[1]).toEqual({ reason: 'Data dobel' });
    });
});
