import { screen } from '@testing-library/react';
import { beforeEach, describe, expect, it } from 'vitest';

import { publicTranslations } from '@/components/public/fixtures';
import { renderPage, sharedProps } from '@/test/inertia';
import type { SharedProps } from '@/types';

import Beranda from './Beranda';

function show(locale: SharedProps['locale'], t: SharedProps['t'] = publicTranslations) {
    return renderPage('Demo/Beranda', Beranda, sharedProps({ locale, t }), locale === 'id' ? '/' : `/${locale}`);
}

describe('Demo/Beranda', () => {
    beforeEach(() => {
        localStorage.clear();
        sessionStorage.clear();
        document.documentElement.removeAttribute('dir');
        document.documentElement.removeAttribute('lang');
    });

    it('welcomes visitors with the school name from the props', async () => {
        await show('id');

        expect(screen.getByRole('heading', { level: 1 })).toHaveTextContent('Selamat datang di Sekolah Contoh');
        expect(screen.getByRole('link', { name: 'Baca Panduan' })).toHaveAttribute('href', '/panduan');
        expect(document.documentElement).toHaveAttribute('dir', 'ltr');
    });

    it('switches to RTL in Arabic and uses the translations sent by the server', async () => {
        await show('ar', {
            ...publicTranslations,
            App: { ...publicTranslations.App, readGuide: 'اقرأ دليل التسجيل' },
            Publik: { ...publicTranslations.Publik, home: { welcome: 'أهلًا بكم في {school}' } },
        });

        expect(document.documentElement).toHaveAttribute('dir', 'rtl');
        expect(document.documentElement).toHaveAttribute('lang', 'ar');
        expect(screen.getByRole('heading', { level: 1 })).toHaveTextContent('أهلًا بكم في Sekolah Contoh');
        expect(screen.getByRole('link', { name: 'اقرأ دليل التسجيل' })).toBeInTheDocument();
        // Built-in Arabic text where the server has no line yet; digits stay Western (D-109).
        expect(screen.getByRole('heading', { level: 2 })).toHaveTextContent('خطوات التسجيل');
        expect(screen.getByText('1')).toBeInTheDocument();
    });

    it('reads in English', async () => {
        await show('en');

        expect(screen.getByRole('heading', { level: 1 })).toHaveTextContent('Welcome to Sekolah Contoh');
        expect(screen.getByRole('heading', { level: 2 })).toHaveTextContent('How to register');
    });
});
