import { screen } from '@testing-library/react';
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
        await mount({ requirementsUrl: '/persyaratan', scheduleUrl: '/jadwal', registerUrl: null, qnaUrl: null });

        expect(screen.getByRole('heading', { level: 1, name: 'Panduan pendaftaran' })).toBeInTheDocument();
        expect(screen.getByTestId('guide-steps').querySelectorAll('li')).toHaveLength(7);
        expect(screen.getByText('Langkah 4')).toBeInTheDocument();
        expect(screen.getByRole('link', { name: /Aksi schedule/ })).toHaveAttribute('href', '/jadwal');
        expect(screen.queryByRole('link', { name: /Aksi form/ })).toBeNull();
    });

    it('links the form once registration exists', async () => {
        await mount({ requirementsUrl: null, scheduleUrl: null, registerUrl: '/daftar', qnaUrl: '/tanya-jawab' });

        expect(screen.getByRole('link', { name: /Aksi form/ })).toHaveAttribute('href', '/daftar');
        expect(screen.queryByRole('link', { name: /Aksi requirements/ })).toBeNull();
    });
});
