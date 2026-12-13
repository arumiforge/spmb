import { render, screen } from '@testing-library/react';
import { afterEach, describe, expect, it, vi } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';
import '@/components/spmb/test-dom';
import { resetPage, setPage } from '@/components/spmb/test-inertia';

import Detail from './Detail';

vi.mock('@inertiajs/react', () => import('@/components/spmb/test-inertia'));

const t = {
    Riwayat: {
        changes: 'Yang berubah',
        noChanges: 'Tidak ada isian yang tercatat.',
        field: 'Isian',
        before: 'Sebelum',
        after: 'Sesudah',
        backToList: 'Kembali ke daftar',
        ipAddress: 'Alamat IP',
    },
};

function show(changes: unknown[], links: Record<string, string | null> = {}) {
    setPage({
        props: {
            ...sharedProps({ t }),
            entry: {
                id: 9,
                time: '10 Januari 2027, 09.30 WIB',
                who: 'Siti Aminah',
                event: { code: 'user_roles_changed', label: 'Peran diubah', tone: 'info' },
                subject: 'Pengguna · Siti Aminah',
                ip: '10.0.0.7',
                device: '',
                page: '/admin/pengguna/1/ubah',
            },
            changes,
            links: { index: '/admin/riwayat', subjectHistory: null, openSubject: null, ...links },
        },
    });
    render(<Detail />);
}

afterEach(() => resetPage());

describe('Riwayat/Detail', () => {
    it('shows readable values before and after per field', () => {
        show(
            [
                { field: 'roles', label: 'Peran', old: 'Panitia', new: 'Admin Sekolah, Panitia' },
                { field: 'password', label: 'Kata sandi', old: '(disembunyikan)', new: '(disembunyikan)' },
            ],
            { subjectHistory: '/admin/riwayat?filter%5Bdata%5D=users&id=1' },
        );

        expect(screen.getAllByText('Peran').length).toBeGreaterThan(0);
        expect(screen.getAllByText('Admin Sekolah, Panitia').length).toBeGreaterThan(0);
        expect(screen.getAllByText('(disembunyikan)').length).toBeGreaterThan(0);
        expect(screen.getByText('10.0.0.7')).toBeInTheDocument();
        expect(screen.getAllByText('Peran diubah').length).toBeGreaterThan(0);
        expect(screen.getByRole('link', { name: /Kembali ke daftar/ })).toHaveAttribute('href', '/admin/riwayat');
        expect(document.body.textContent).not.toContain('{');
    });

    it('says so when no field was stored', () => {
        show([]);
        expect(screen.getByText('Tidak ada isian yang tercatat.')).toBeInTheDocument();
    });
});
