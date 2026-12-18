import { screen } from '@testing-library/react';
import { beforeAll, describe, expect, it } from 'vitest';

import { renderPage, sharedProps } from '@/test/inertia';

import AturVerifikasi from './AturVerifikasi';
import KodeCadangan from './KodeCadangan';
import Masuk from './Masuk';
import Verifikasi from './Verifikasi';

/** A few real lines of lang/id/Akun.php, enough to find the fields by their labels. */
const t = {
    Akun: {
        loginTitle: 'Masuk ke Akun Petugas',
        loginTitlePlatform: 'Masuk ke Portal SPMB',
        loginField: 'Email atau nama pengguna',
        password: 'Kata sandi',
        loginButton: 'Masuk',
        passkeyButton: 'Masuk dengan Passkey',
        notStaff: 'Calon murid atau orang tua? Anda tidak perlu masuk.',
        verifyTitle: 'Verifikasi Dua Langkah',
        verifyCode: 'Kode verifikasi',
        tfTitle: 'Verifikasi Dua Langkah',
        tfRequired: 'Akun Anda wajib memakai verifikasi dua langkah.',
        tfConfirmCode: 'Kode 6 angka dari aplikasi',
        tfQrAlt: 'Kode QR untuk aplikasi Google Authenticator',
        tfCodesTitle: 'Simpan Kode Cadangan Anda',
        tfCodesDone: 'Saya Sudah Menyimpannya',
    },
};

describe('Auth pages', () => {
    beforeAll(() => {
        // The remember-me checkbox (Radix) measures itself; jsdom has no ResizeObserver.
        globalThis.ResizeObserver ??= class {
            observe() {}
            unobserve() {}
            disconnect() {}
        };
    });

    it('asks for email or username and password, and offers a passkey', async () => {
        await renderPage(
            'Auth/Masuk',
            Masuk as never,
            {
                ...sharedProps({ t, errors: { login: 'Email, nama pengguna, atau kata sandi belum sesuai.' } }),
                isPlatform: false,
                urls: { submit: '/masuk', passkeyOptions: '/masuk/passkey/opsi', passkeySignIn: '/masuk/passkey' },
            },
            '/masuk',
        );

        expect(screen.getByRole('heading', { level: 1, name: 'Masuk ke Akun Petugas' })).toBeInTheDocument();
        expect(screen.getByLabelText('Email atau nama pengguna')).toHaveAttribute('aria-invalid', 'true');
        expect(screen.getByText('Email, nama pengguna, atau kata sandi belum sesuai.')).toBeInTheDocument();
        expect(screen.getByLabelText('Kata sandi')).toHaveAttribute('type', 'password');
        expect(screen.getByRole('button', { name: 'Masuk dengan Passkey' })).toBeInTheDocument();
        expect(screen.getByText(t.Akun.notStaff)).toBeInTheDocument();
    });

    it('shows the portal title and no note for parents on the central host', async () => {
        await renderPage(
            'Auth/Masuk',
            Masuk as never,
            {
                ...sharedProps({ t }),
                isPlatform: true,
                urls: { submit: '/masuk', passkeyOptions: '/masuk/passkey/opsi', passkeySignIn: '/masuk/passkey' },
            },
            '/masuk',
        );

        expect(screen.getByRole('heading', { level: 1, name: 'Masuk ke Portal SPMB' })).toBeInTheDocument();
        expect(screen.queryByText(t.Akun.notStaff)).not.toBeInTheDocument();
    });

    it('asks for the code after the password', async () => {
        await renderPage(
            'Auth/Verifikasi',
            Verifikasi as never,
            { ...sharedProps({ t }), isPlatform: false, urls: { submit: '/masuk/verifikasi', cancel: '/masuk' } },
            '/masuk/verifikasi',
        );

        expect(screen.getByLabelText('Kode verifikasi')).toHaveAttribute('autocomplete', 'one-time-code');
    });

    it('shows the QR code, the key to type and the confirm field', async () => {
        await renderPage(
            'Auth/AturVerifikasi',
            AturVerifikasi as never,
            {
                ...sharedProps({ t }),
                required: true,
                qrSvg: '<svg xmlns="http://www.w3.org/2000/svg"></svg>',
                secret: 'ABCD EFGH',
                urls: { submit: '/atur-verifikasi', logout: '/keluar' },
            },
            '/atur-verifikasi',
        );

        expect(screen.getByText(t.Akun.tfRequired)).toBeInTheDocument();
        expect(screen.getByRole('img', { name: t.Akun.tfQrAlt })).toBeInTheDocument();
        expect(screen.getByTestId('two-factor-secret')).toHaveTextContent('ABCD EFGH');
        expect(screen.getByLabelText('Kode 6 angka dari aplikasi')).toBeInTheDocument();
    });

    it('lists the recovery codes once', async () => {
        await renderPage(
            'Auth/KodeCadangan',
            KodeCadangan as never,
            { ...sharedProps({ t }), codes: ['AAAAA-11111', 'BBBBB-22222'], urls: { done: '/dasbor' } },
            '/atur-verifikasi/kode-cadangan',
        );

        expect(screen.getAllByRole('listitem')).toHaveLength(2);
        expect(screen.getByRole('link', { name: 'Saya Sudah Menyimpannya' })).toHaveAttribute('href', '/dasbor');
    });
});
