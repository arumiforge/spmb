import { screen, within } from '@testing-library/react';
import { beforeEach, describe, expect, it } from 'vitest';

import { publicTranslations } from '@/components/public/fixtures';
import { renderPage, sharedProps } from '@/test/inertia';
import type { SharedProps } from '@/types';

import { situsTranslations, wave } from './components/jadwal/fixtures';
import type { JadwalProps } from './components/jadwal/types';
import Jadwal from './Jadwal';

function show(props: Partial<JadwalProps> = {}, locale: SharedProps['locale'] = 'id', t: SharedProps['t'] = {}) {
    const page: JadwalProps = {
        academicYear: '2027/2028',
        intro: null,
        waves: [wave()],
        zone: 'WIB',
        links: { register: null, requirements: '/persyaratan', schedule: '/jadwal' },
        ...props,
    };

    return renderPage(
        'Situs/Jadwal',
        Jadwal,
        { ...sharedProps({ locale, t: { ...publicTranslations, ...situsTranslations, ...t } }), ...page },
        locale === 'id' ? '/jadwal' : `/${locale}/jadwal`,
    );
}

describe('Situs/Jadwal', () => {
    beforeEach(() => {
        localStorage.clear();
        document.documentElement.removeAttribute('dir');
    });

    it('shows the year, each wave with its dates, quota and stages', async () => {
        await show();

        expect(screen.getByRole('heading', { level: 1 })).toHaveTextContent('Jadwal pendaftaran');
        expect(screen.getByTestId('academic-year')).toHaveTextContent('Tahun ajaran 2027/2028');
        expect(screen.getByRole('heading', { level: 2, name: 'Gelombang 1' })).toBeInTheDocument();
        expect(screen.getByText('Sedang dibuka')).toBeInTheDocument();
        expect(screen.getAllByText(/Minggu, 31 Januari 2027/).length).toBeGreaterThan(0);
        expect(screen.getByText('120 murid')).toBeInTheDocument();
        expect(screen.getByTestId('times-note')).toHaveTextContent('WIB');

        const stages = screen.getAllByTestId('wave-stage');
        expect(stages.map((stage) => stage.dataset.stage)).toEqual([
            'registration',
            'test',
            'announcement',
            'reregistration',
        ]);
        expect(stages[0]).toHaveAttribute('data-state', 'current');
        expect(within(stages[1]!).getByText(situsTranslations.SitusJadwal.testPending)).toBeInTheDocument();
    });

    it('shows the introduction of the school instead of the standard text', async () => {
        await show({ intro: 'Jadwal dapat berubah.' });

        expect(screen.getByTestId('page-intro')).toHaveTextContent('Jadwal dapat berubah.');
    });

    it('shows an empty state when nothing is planned', async () => {
        await show({ waves: [], academicYear: null });

        expect(screen.getByTestId('waves-empty')).toHaveTextContent('Jadwal belum tersedia');
        expect(screen.queryByTestId('academic-year')).not.toBeInTheDocument();
        expect(screen.queryByTestId('times-note')).not.toBeInTheDocument();
    });

    it('offers "Daftar sekarang" only when the server sends the form link', async () => {
        await show();
        expect(screen.queryByTestId('action-register')).not.toBeInTheDocument();
        expect(screen.getByTestId('action-requirements')).toHaveAttribute('href', '/persyaratan');
    });

    it('links to the registration form once it exists', async () => {
        await show({ links: { register: '/daftar', requirements: null, schedule: null } });

        expect(screen.getByTestId('action-register')).toHaveAttribute('href', '/daftar');
        expect(screen.queryByTestId('action-requirements')).not.toBeInTheDocument();
    });

    it('reads right to left in Arabic with the texts from the server', async () => {
        await show({ waves: [wave({ name: 'الموجة الأولى' })] }, 'ar', {
            SitusJadwal: { ...situsTranslations.SitusJadwal, title: 'جدول التسجيل' },
        });

        expect(document.documentElement).toHaveAttribute('dir', 'rtl');
        expect(screen.getByRole('heading', { level: 1 })).toHaveTextContent('جدول التسجيل');
        expect(screen.getByRole('heading', { level: 2 })).toHaveTextContent('الموجة الأولى');
    });
});
