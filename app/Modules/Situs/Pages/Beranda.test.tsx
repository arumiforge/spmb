import { screen } from '@testing-library/react';
import { beforeEach, describe, expect, it } from 'vitest';

import { publicTranslations } from '@/components/public/fixtures';
import { renderPage, sharedProps } from '@/test/inertia';
import type { SharedProps } from '@/types';

import Beranda from './Beranda';
import type { BerandaProps } from './components/beranda/types';
import { moment, situsTranslations, wave } from './components/jadwal/fixtures';

const photo = { src: '/aset/foto-1.webp', width: 1200, height: 800 };

function show(props: Partial<BerandaProps> = {}, locale: SharedProps['locale'] = 'id', t: SharedProps['t'] = {}) {
    const page: BerandaProps = {
        hero: { name: 'Sekolah Contoh', tagline: 'Belajar dengan gembira', motto: null, photo, logo: null },
        sections: [
            { type: 'waves', title: null, body: null },
            { type: 'dates', title: null, body: null },
            { type: 'steps', title: null, body: null },
            { type: 'photos', title: null, body: null },
        ],
        academicYear: '2027/2028',
        waves: [wave()],
        keyDates: [
            {
                key: 'closes',
                wave: 'Gelombang 1',
                moment: moment('2027-01-31T23:59:00+07:00', 'Minggu, 31 Januari 2027', '23.59 WIB'),
            },
        ],
        steps: ['registration', 'documents', 'announcement'],
        photos: [{ ...photo, src: '/aset/foto-2.webp' }],
        links: { register: null, requirements: '/persyaratan', schedule: '/jadwal' },
        ...props,
    };

    return renderPage(
        'Situs/Beranda',
        Beranda,
        { ...sharedProps({ locale, t: { ...publicTranslations, ...situsTranslations, ...t } }), ...page },
        locale === 'id' ? '/' : `/${locale}`,
    );
}

function sectionIds(): string[] {
    return screen.getAllByTestId(/^home-section-/).map((section) => section.dataset.testid ?? '');
}

describe('Situs/Beranda', () => {
    beforeEach(() => {
        localStorage.clear();
        document.documentElement.removeAttribute('dir');
    });

    it('shows the school, the open wave and the default sections in order', async () => {
        await show();

        expect(screen.getByRole('heading', { level: 1 })).toHaveTextContent('Sekolah Contoh');
        expect(screen.getByTestId('hero-tagline')).toHaveTextContent('Belajar dengan gembira');
        expect(screen.getByTestId('hero-notice')).toHaveTextContent(
            'Pendaftaran Gelombang 1 sedang dibuka sampai Minggu, 31 Januari 2027.',
        );
        expect(sectionIds()).toEqual([
            'home-section-waves',
            'home-section-dates',
            'home-section-steps',
            'home-section-photos',
        ]);
        expect(screen.getAllByTestId('home-step').map((step) => step.dataset.step)).toEqual([
            'registration',
            'documents',
            'announcement',
        ]);
        expect(screen.getByText('Pendaftaran Gelombang 1 ditutup')).toBeInTheDocument();
    });

    it('loads the hero photo first and the other photos lazily, with their size reserved', async () => {
        await show();

        const hero = screen.getByTestId('hero-photo');
        expect(hero).toHaveAttribute('loading', 'eager');
        expect(hero).toHaveAttribute('fetchpriority', 'high');
        expect(hero).toHaveAttribute('width', '1200');
        expect(hero).toHaveAttribute('sizes');

        const [other] = screen.getAllByTestId('home-photo');
        expect(other).toHaveAttribute('loading', 'lazy');
        expect(other).toHaveAttribute('height', '800');
    });

    it('shows a logo panel in the brand colour without a photo', async () => {
        await show({
            hero: { name: 'Sekolah Contoh', tagline: null, motto: null, photo: null, logo: '/aset/logo.webp' },
        });

        expect(screen.queryByTestId('hero-photo')).not.toBeInTheDocument();
        expect(screen.getByTestId('hero-logo-panel')).toHaveClass('bg-primary');
        expect(screen.getByAltText('Logo Sekolah Contoh')).toHaveAttribute('src', '/aset/logo.webp');
    });

    it('offers the requirements and the schedule until the registration form exists', async () => {
        await show();

        expect(screen.queryByTestId('cta-register')).not.toBeInTheDocument();
        expect(screen.getByTestId('cta-requirements')).toHaveAttribute('href', '/persyaratan');
        expect(screen.getByTestId('cta-schedule')).toHaveAttribute('href', '/jadwal');
    });

    it('puts "Daftar sekarang" first once the form exists', async () => {
        await show({ links: { register: '/daftar', requirements: '/persyaratan', schedule: '/jadwal' } });

        expect(screen.getByTestId('cta-register')).toHaveAttribute('href', '/daftar');
        expect(screen.queryByTestId('cta-requirements')).not.toBeInTheDocument();
        expect(screen.getByTestId('cta-schedule')).toBeInTheDocument();
    });

    it('shows only the hero while the website is off', async () => {
        await show({
            sections: [],
            waves: [],
            keyDates: [],
            steps: [],
            photos: [],
            academicYear: null,
            links: { register: null, requirements: null, schedule: null },
        });

        expect(screen.getByRole('heading', { level: 1 })).toBeInTheDocument();
        expect(screen.queryAllByTestId(/^home-section-/)).toHaveLength(0);
        expect(screen.queryByTestId('hero-actions')).not.toBeInTheDocument();
    });

    it("follows the school's own order, skips empty bands and shows its texts", async () => {
        await show({
            sections: [
                { type: 'text', title: 'Sambutan', body: 'Selamat datang.\nSilakan mendaftar.' },
                { type: 'photos', title: 'Galeri', body: null },
                { type: 'dates', title: null, body: null },
            ],
            photos: [],
        });

        expect(sectionIds()).toEqual(['home-section-text-0', 'home-section-dates']);
        expect(screen.getByRole('heading', { level: 2, name: 'Sambutan' })).toBeInTheDocument();
        expect(screen.getByText(/Silakan mendaftar/)).toBeInTheDocument();
    });

    it('reads right to left in Arabic', async () => {
        await show({}, 'ar', {
            SitusBeranda: {
                ...situsTranslations.SitusBeranda,
                steps: { ...situsTranslations.SitusBeranda.steps, title: 'كيفية التسجيل' },
            },
        });

        expect(document.documentElement).toHaveAttribute('dir', 'rtl');
        expect(screen.getByRole('heading', { level: 2, name: 'كيفية التسجيل' })).toBeInTheDocument();
    });
});
