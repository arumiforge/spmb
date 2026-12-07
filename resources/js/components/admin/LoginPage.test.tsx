// Lives here, not next to the page: resources/js/app.tsx bundles every file under pages/ as a page.
import { render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { beforeEach, describe, expect, it, vi } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';

import Login from '@/pages/Auth/Login';

const page = vi.hoisted(() => ({ props: {} as Record<string, unknown>, flash: {} as Record<string, unknown> }));
const post = vi.hoisted(() => vi.fn());

// jsdom has no ResizeObserver; Radix's checkbox measures itself with it.
vi.stubGlobal(
    'ResizeObserver',
    class {
        observe() {}
        unobserve() {}
        disconnect() {}
    },
);

vi.mock('@inertiajs/react', () => ({
    usePage: () => page,
    Head: () => null,
    router: { post },
}));

const t = {
    Akun: {
        loginTitle: 'Masuk ke Akun Petugas',
        loginField: 'Email atau nama pengguna',
        loginFieldRequired: 'Isi email atau nama pengguna Anda.',
        password: 'Kata sandi',
        passwordRequired: 'Isi kata sandi Anda.',
        loginButton: 'Masuk',
        rememberMe: 'Ingat saya di perangkat ini',
    },
};

describe('Login', () => {
    beforeEach(() => {
        post.mockReset();
        page.flash = {};
        page.props = {
            ...sharedProps({ auth: { user: null }, t }),
            action: '/masuk',
            allowRemember: true,
            old: { login: '', remember: false },
        };
    });

    it('checks empty fields before sending', async () => {
        render(<Login />);

        await userEvent.click(screen.getByRole('button', { name: 'Masuk' }));

        expect(await screen.findByText('Isi email atau nama pengguna Anda.')).toBeInTheDocument();
        expect(screen.getByText('Isi kata sandi Anda.')).toBeInTheDocument();
        expect(post).not.toHaveBeenCalled();
    });

    it('sends the form as form data', async () => {
        render(<Login />);

        await userEvent.type(screen.getByLabelText('Email atau nama pengguna'), 'ani');
        await userEvent.type(screen.getByLabelText('Kata sandi'), 'Rahasia-Kuat-2027');
        await userEvent.click(screen.getByLabelText('Ingat saya di perangkat ini'));
        await userEvent.click(screen.getByRole('button', { name: 'Masuk' }));

        expect(post).toHaveBeenCalledWith(
            '/masuk',
            { login: 'ani', password: 'Rahasia-Kuat-2027', remember: true },
            expect.objectContaining({ forceFormData: true }),
        );
    });

    it('shows the server answer: field errors and the sign-in error', () => {
        page.flash = { error: 'Email atau kata sandi belum sesuai.' };
        page.props = { ...page.props, errors: { login: 'Isi email atau nama pengguna Anda (server).' } };

        render(<Login />);

        expect(screen.getByRole('alert')).toHaveTextContent('Email atau kata sandi belum sesuai.');
        expect(screen.getByText('Isi email atau nama pengguna Anda (server).')).toBeInTheDocument();
        expect(screen.getByLabelText('Email atau nama pengguna')).toHaveAttribute('aria-invalid', 'true');
    });

    it('hides remember me when the setting is off', () => {
        page.props = { ...page.props, allowRemember: false };
        render(<Login />);

        expect(screen.queryByLabelText('Ingat saya di perangkat ini')).toBeNull();
    });
});
