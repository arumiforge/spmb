import { screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';

import { renderPage, sharedProps } from '@/test/inertia';
import type { SharedProps } from '@/types';

import ErrorPage from './Error';

function show(status: number, overrides: Partial<SharedProps> = {}) {
    return renderPage('Error', ErrorPage, { ...sharedProps(overrides), status }, '/tidak-ada');
}

describe('Error page', () => {
    it.each([
        [403, 'Anda belum bisa membuka halaman ini', 'Kembali'],
        [404, 'Halaman tidak ditemukan', 'Kembali'],
        [419, 'Halaman sudah terlalu lama terbuka', 'Muat ulang'],
        [429, 'Terlalu banyak percobaan', 'Kembali'],
        [500, 'Ada kendala di sistem kami', 'Muat ulang'],
        [503, 'Sedang ada perbaikan sebentar', 'Muat ulang'],
    ])('explains status %i in plain words and links the guide', async (status, title, next) => {
        await show(status);

        expect(screen.getByRole('heading', { level: 1, name: title })).toBeInTheDocument();
        expect(screen.getByText(`Kode ${status}`)).toBeInTheDocument();
        expect(screen.getByRole('link', { name: 'Baca Panduan' })).toHaveAttribute('href', '/panduan');
        expect(screen.getByRole('link', { name: 'Kembali ke Beranda' })).toHaveAttribute('href', '/');
        expect(screen.getByRole('button', { name: next })).toBeInTheDocument();
    });

    it('sends signed-in staff back to the dashboard', async () => {
        await show(403, {
            auth: {
                user: {
                    id: 1,
                    name: 'Ani',
                    username: 'ani',
                    email: 'ani@contoh.test',
                    isSupport: false,
                    isPlatform: false,
                    roles: ['Panitia'],
                },
            },
        });

        expect(screen.getByRole('link', { name: 'Kembali ke Dasbor' })).toHaveAttribute('href', '/demo/dasbor');
    });

    it('uses the Error language lines when the server sends them', async () => {
        await show(404, {
            locale: 'en',
            t: {
                Error: {
                    404: { title: 'Page not found', text: 'Check the address.' },
                    readGuide: 'Read the guide',
                    backHome: 'Back to home',
                    code: 'Code {0}',
                },
            },
        });

        expect(screen.getByRole('heading', { name: 'Page not found' })).toBeInTheDocument();
        expect(screen.getByText('Code 404')).toBeInTheDocument();
        expect(screen.getByRole('link', { name: 'Read the guide' })).toHaveAttribute('href', '/panduan');
        expect(screen.getByRole('link', { name: 'Back to home' })).toHaveAttribute('href', '/en');
    });

    it('treats an unknown status as a server error', async () => {
        await show(418);

        expect(screen.getByRole('heading', { name: 'Ada kendala di sistem kami' })).toBeInTheDocument();
    });
});
