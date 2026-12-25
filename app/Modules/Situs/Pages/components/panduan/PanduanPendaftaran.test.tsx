import { screen, within } from '@testing-library/react';
import { beforeEach, describe, expect, it } from 'vitest';

import { publicTranslations, siteChrome } from '@/components/public/fixtures';
import { renderPage, sharedProps } from '@/test/inertia';

import PanduanPendaftaran from '../../PanduanPendaftaran';

const steps = Object.fromEntries(
    ['requirements', 'documents', 'schedule', 'form', 'proof', 'test', 'result'].map((key) => [
        key,
        { title: `Judul ${key}`, text: `Teks ${key}`, action: `Aksi ${key}` },
    ]),
);

const t = { ...publicTranslations, SitusPanduan: { title: 'Panduan pendaftaran', step: 'Langkah {n}', steps } };

const none = {
    requirementsUrl: null,
    scheduleUrl: null,
    registerUrl: null,
    qnaUrl: null,
    resultStatusUrl: null,
    announcementsUrl: null,
};

function mount(guide: App.Modules.Situs.Data.PanduanPendaftaranData) {
    return renderPage(
        'Situs/PanduanPendaftaran',
        PanduanPendaftaran,
        { ...sharedProps({ t }), site: siteChrome(), guide },
        '/panduan-pendaftaran',
    );
}

describe('PanduanPendaftaran page', () => {
    beforeEach(() => {
        Object.defineProperty(window, 'matchMedia', {
            configurable: true,
            value: () => ({ matches: false, addEventListener() {}, removeEventListener() {} }),
        });
    });

    it('shows the numbered steps with links only to pages that exist', async () => {
        await mount({ ...none, requirementsUrl: '/persyaratan', scheduleUrl: '/jadwal' });

        expect(screen.getByRole('heading', { level: 1, name: 'Panduan pendaftaran' })).toBeInTheDocument();
        expect(screen.getByTestId('guide-steps').querySelectorAll('li')).toHaveLength(7);
        expect(screen.getByText('Langkah 4')).toBeInTheDocument();
        expect(screen.getByRole('link', { name: /Aksi schedule/ })).toHaveAttribute('href', '/jadwal');
        expect(screen.queryByRole('link', { name: /Aksi form/ })).toBeNull();
    });

    it('links the form once registration exists', async () => {
        await mount({ ...none, registerUrl: '/daftar', qnaUrl: '/tanya-jawab' });

        expect(screen.getByRole('link', { name: /Aksi form/ })).toHaveAttribute('href', '/daftar');
        expect(screen.queryByRole('link', { name: /Aksi requirements/ })).toBeNull();
    });

    it('explains the day of the results only while the school announces them here', async () => {
        const { unmount } = await mount(none);
        expect(screen.queryByTestId('guide-result-day')).toBeNull();
        unmount();

        await mount({ ...none, resultStatusUrl: '/cek-status', announcementsUrl: '/pengumuman' });
        const day = within(screen.getByTestId('guide-result-day'));
        expect(day.getAllByRole('link').map((link) => link.getAttribute('href'))).toEqual([
            '/cek-status',
            '/pengumuman',
        ]);
    });
});
