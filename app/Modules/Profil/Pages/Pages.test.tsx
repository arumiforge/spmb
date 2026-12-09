import { render, screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';
import '@/components/spmb/test-dom';
import { resetPage, router, setPage } from '@/components/spmb/test-inertia';

import DuaLangkah from './DuaLangkah';
import Index from './Index';
import KodeCadangan from './KodeCadangan';

vi.mock('@inertiajs/react', () => import('@/components/spmb/test-inertia'));

const replaceProp = vi.fn();
Object.assign(router, { replaceProp });

const t = {
    Akun: {
        password: 'Kata sandi',
        tfEnable: 'Aktifkan',
        tfConfirmCode: 'Kode 6 angka dari aplikasi',
        tfQrAlt: 'Kode QR',
        tfNewCodes: 'Buat Kode Baru',
        tfDisable: 'Matikan',
        tfDisableConfirm: 'Matikan verifikasi dua langkah untuk akun ini?',
        tfCannotDisable: 'Peran Anda wajib memakai verifikasi dua langkah.',
        twoFactorRequired: 'Wajib untuk peran Anda',
        twoFactorOn: 'Aktif',
        tfCodesDone: 'Saya Sudah Menyimpannya',
    },
    Profil: { regenConfirmTitle: 'Buat kode cadangan baru?', codesListLabel: 'Kode cadangan' },
    App: { changePassword: 'Ganti Kata Sandi' },
};
const links = { enable: '/aktifkan', disable: '/matikan', regenerate: '/kode-cadangan' };

beforeEach(() => {
    replaceProp.mockReset();
    router.visit.mockReset();
});
afterEach(() => resetPage());

describe('Profil/Index', () => {
    it('shows the account, its roles and the two-step state', () => {
        setPage({
            props: {
                ...sharedProps({ t }),
                account: {
                    name: 'Budi Santoso',
                    fullName: 'Budi Santoso',
                    username: 'budi',
                    email: 'budi@contoh.sch.id',
                    lastActive: null,
                    roles: ['Panitia', 'Petugas Tes'],
                },
                twoFactor: { enabled: true, required: true },
                links: { password: '/admin/profil/kata-sandi', twoFactor: '/admin/profil/verifikasi-dua-langkah' },
            },
        });
        render(<Index />);

        expect(screen.getAllByText('Budi Santoso').length).toBeGreaterThan(0);
        expect(screen.getByText('Petugas Tes')).toBeInTheDocument();
        expect(screen.getByText('Wajib untuk peran Anda')).toBeInTheDocument();
        expect(screen.getByRole('link', { name: /Ganti Kata Sandi/ })).toHaveAttribute(
            'href',
            '/admin/profil/kata-sandi',
        );
    });
});

describe('Profil/DuaLangkah', () => {
    it('sets up with the QR code and sends the code', async () => {
        const user = userEvent.setup();
        setPage({
            props: {
                ...sharedProps({ t }),
                enabled: false,
                required: false,
                remaining: 0,
                total: 8,
                secret: 'ABCD EFGH',
                qr: 'data:image/svg+xml;base64,AA',
                links,
            },
        });
        render(<DuaLangkah />);

        expect(screen.getByRole('img', { name: 'Kode QR' })).toHaveAttribute('src', 'data:image/svg+xml;base64,AA');
        await user.type(screen.getByRole('textbox', { name: /Kode 6 angka/ }), '123456');
        await user.click(screen.getByRole('button', { name: 'Aktifkan' }));

        await waitFor(() => expect(router.visit).toHaveBeenCalledTimes(1));
        expect(router.visit.mock.calls[0]).toEqual([
            '/aktifkan',
            expect.objectContaining({ data: { code: '123456' } }),
        ]);
    });

    it('asks before making new codes and sends the password', async () => {
        const user = userEvent.setup();
        setPage({
            props: {
                ...sharedProps({ t }),
                enabled: true,
                required: true,
                remaining: 7,
                total: 8,
                secret: null,
                qr: null,
                links,
            },
        });
        render(<DuaLangkah />);

        expect(screen.queryByRole('button', { name: 'Matikan' })).not.toBeInTheDocument();
        expect(screen.getByText('Peran Anda wajib memakai verifikasi dua langkah.')).toBeInTheDocument();

        await user.type(screen.getByLabelText(/Kata sandi/), 'Rahasia-Kuat-2027');
        await user.click(screen.getByRole('button', { name: 'Buat Kode Baru' }));
        const dialog = await screen.findByRole('alertdialog', { name: 'Buat kode cadangan baru?' });
        expect(router.visit).not.toHaveBeenCalled();
        await user.click(within(dialog).getByRole('button', { name: 'Buat Kode Baru' }));

        await waitFor(() => expect(router.visit).toHaveBeenCalledTimes(1));
        expect(router.visit.mock.calls[0]).toEqual([
            '/kode-cadangan',
            expect.objectContaining({ data: { password: 'Rahasia-Kuat-2027' } }),
        ]);
    });
});

describe('Profil/KodeCadangan', () => {
    it('shows the codes once and wipes them from the history', () => {
        setPage({
            props: {
                ...sharedProps({ t }),
                codes: ['AAAAA-22222', 'BBBBB-33333'],
                done: '/admin/profil/verifikasi-dua-langkah',
            },
        });
        render(<KodeCadangan />);

        expect(within(screen.getByRole('list', { name: 'Kode cadangan' })).getAllByRole('listitem')).toHaveLength(2);
        expect(replaceProp).toHaveBeenCalledWith('codes', []);
        expect(screen.getByRole('link', { name: /Saya Sudah Menyimpannya/ })).toHaveAttribute(
            'href',
            '/admin/profil/verifikasi-dua-langkah',
        );
    });
});
