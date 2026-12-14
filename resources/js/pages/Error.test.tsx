import { render, screen } from '@testing-library/react';
import { afterEach, describe, expect, it, vi } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';
import '@/components/spmb/test-dom';
import { resetPage, setPage } from '@/components/spmb/test-inertia';

import ErrorPage from './Error';

vi.mock('@inertiajs/react', async () => ({ ...(await import('@/components/spmb/test-inertia')), Head: () => null }));

const t = {
    App: {
        notFoundTitle: 'Halaman tidak ditemukan',
        notFoundText: 'Alamatnya mungkin salah.',
        backHome: 'Kembali ke Beranda',
        backDashboard: 'Kembali ke Dasbor',
        back: 'Kembali',
        readGuide: 'Baca Panduan',
        contactWhatsapp: 'Hubungi Panitia lewat WhatsApp',
    },
};

function show(staff: boolean, features: string[] = ['Panduan'], whatsapp = '') {
    setPage({
        props: {
            ...sharedProps({
                t,
                features,
                auth: { user: staff ? { id: 1, name: 'Ani', username: 'ani', roles: ['admin'] } : null },
                urls: {
                    home: 'https://spmb.test/',
                    dashboard: 'https://spmb.test/admin',
                    profile: '',
                    password: '',
                    login: '',
                    logout: '',
                },
            }),
            status: 404,
            whatsapp,
        },
    });
    render(<ErrorPage />);
}

afterEach(() => resetPage());

describe('App/Error', () => {
    it('sends visitors to the public guide, next to home and WhatsApp', () => {
        show(false, ['Panduan'], '6281234');

        expect(screen.getByRole('link', { name: 'Baca Panduan' })).toHaveAttribute('href', 'https://spmb.test/panduan');
        expect(screen.getByRole('link', { name: 'Kembali ke Beranda' })).toHaveAttribute('href', 'https://spmb.test/');
        expect(screen.getByRole('link', { name: /WhatsApp/ })).toHaveAttribute('href', 'https://wa.me/6281234');
    });

    it('sends signed-in staff to the dashboard guide', () => {
        show(true);

        expect(screen.getByRole('link', { name: 'Baca Panduan' })).toHaveAttribute(
            'href',
            'https://spmb.test/admin/panduan',
        );
        expect(screen.getByRole('link', { name: 'Kembali ke Dasbor' })).toBeInTheDocument();
        expect(screen.queryByRole('link', { name: /WhatsApp/ })).not.toBeInTheDocument();
    });

    it('hides the button while the guide feature is switched off', () => {
        show(false, []);

        expect(screen.queryByRole('link', { name: 'Baca Panduan' })).not.toBeInTheDocument();
        expect(screen.getByRole('heading', { name: 'Halaman tidak ditemukan' })).toBeInTheDocument();
    });
});
