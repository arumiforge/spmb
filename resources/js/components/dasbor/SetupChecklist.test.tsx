import { fireEvent, screen, within } from '@testing-library/react';
import { afterEach, describe, expect, it } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';
import Dasbor from '@/pages/Dasbor';
import { renderPage } from '@/test/inertia';

import { readyDismissKey } from './dismiss';

const t = {
    PengaturanChecklist: {
        title: 'Persiapan sekolah',
        intro: 'Lengkapi langkah berikut agar sekolah siap menerima pendaftaran.',
        progress: '{done} dari {total} selesai',
        progressLabel: 'Kemajuan persiapan sekolah',
        action: 'Atur sekarang',
        doneBadge: 'Selesai',
        soon: 'Halamannya segera tersedia',
        readyTitle: 'Sekolah siap menerima pendaftaran',
        readyText: 'Semua langkah persiapan sudah selesai.',
        hide: 'Sembunyikan',
    },
};

const item = (key: string, done: boolean, url: string | null = `/pengaturan/${key}`) => ({
    key,
    label: `Langkah ${key}`,
    hint: `Petunjuk ${key}`,
    done,
    url,
});

function render(checklist: App.Modules.Pengaturan.Data.ChecklistData | null) {
    return renderPage(
        'Dasbor',
        Dasbor as never,
        { ...sharedProps({ t }), title: 'Dasbor', name: 'Ani', checklist, registrations: null },
        '/dasbor',
    );
}

afterEach(() => window.localStorage.clear());

describe('SetupChecklist on the dashboard', () => {
    it('shows the count, a progress bar and a link for each open step', async () => {
        await render({
            items: [item('sekolah', true), item('kelas', false), item('gelombang', false, null)],
            done: 1,
            total: 3,
        });

        const card = screen.getByTestId('setup-checklist');
        expect(within(card).getByText('Persiapan sekolah')).toBeInTheDocument();
        expect(within(card).getByText('1 dari 3 selesai')).toBeInTheDocument();
        expect(within(card).getByRole('progressbar', { name: 'Kemajuan persiapan sekolah' })).toBeInTheDocument();
        expect(within(card).getByText('Selesai')).toBeInTheDocument();
        expect(within(card).getByRole('link', { name: 'Atur sekarang' })).toHaveAttribute('href', '/pengaturan/kelas');
        expect(within(card).getByText('Petunjuk kelas')).toBeInTheDocument();
        expect(within(card).getByText('Halamannya segera tersedia')).toBeInTheDocument();
    });

    it('shows nothing without a checklist', async () => {
        await render(null);

        expect(screen.queryByTestId('setup-checklist')).not.toBeInTheDocument();
        expect(screen.queryByTestId('setup-checklist-ready')).not.toBeInTheDocument();
    });

    it('shows the ready message when all is done and remembers when it is hidden', async () => {
        const checklist = { items: [item('sekolah', true)], done: 1, total: 1 };
        const { unmount } = await render(checklist);

        expect(screen.getByText('Sekolah siap menerima pendaftaran')).toBeInTheDocument();
        fireEvent.click(screen.getByRole('button', { name: 'Sembunyikan' }));
        expect(screen.queryByTestId('setup-checklist-ready')).not.toBeInTheDocument();
        expect(window.localStorage.getItem(readyDismissKey(1))).toBe('1');

        unmount();
        await render(checklist);
        expect(screen.queryByTestId('setup-checklist-ready')).not.toBeInTheDocument();
    });
});
