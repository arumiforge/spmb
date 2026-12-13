import { render, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import type { ComponentProps } from 'react';
import { afterEach, describe, expect, it, vi } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';
import '@/components/spmb/test-dom';
import { resetPage, setPage } from '@/components/spmb/test-inertia';

import { translations } from '../panduan/test-fixtures';
import Index from './Index';
import { excerpt } from './search';
import type { PanduanAdminIndexProps } from './types';

vi.mock('@inertiajs/react', async () => ({
    ...(await import('@/components/spmb/test-inertia')),
    Link: (props: ComponentProps<'a'>) => <a {...props} />,
}));

const t = {
    ...translations,
    Panduan: {
        ...translations.Panduan,
        mineTitle: 'Panduan untuk peran Anda',
        moreTitle: 'Panduan peran lain yang bisa Anda buka',
        lockedTitle: 'Panduan peran lain',
        lockedNote: 'Panduan ini hanya terbuka untuk petugas dengan peran tersebut.',
        lockedBadge: 'Khusus peran ini',
        sectionsCount: '{0} bagian',
        searchAllLabel: 'Cari di semua panduan Anda',
        searchAllFound: '{n} bagian cocok.',
        searchAllNone: 'Tidak ada bagian yang cocok.',
        forPublic: 'Untuk Calon Murid dan Orang Tua',
        noGuideTitle: 'Belum ada panduan untuk peran Anda',
    },
};

function props(overrides: Partial<PanduanAdminIndexProps> = {}): Partial<PanduanAdminIndexProps> {
    return {
        ...sharedProps({ t }),
        title: 'Panduan Penggunaan',
        description: '',
        breadcrumbs: [],
        guides: [
            {
                slug: 'petugas-tes',
                title: 'Panduan Petugas Tes',
                description: 'Mencatat kehadiran peserta.',
                icon: 'test-tube-01',
                url: '/admin/panduan/petugas-tes',
                mine: true,
                sections: [
                    { id: 'mencatat-kehadiran-tes', title: 'Mencatat kehadiran tes', text: 'Tekan Catat Hadir.' },
                    { id: 'mencari-peserta', title: 'Mencari peserta', text: 'Ketik nama di kotak Cari peserta.' },
                ],
            },
            {
                slug: 'panitia',
                title: 'Panduan Panitia',
                description: 'Mendaftarkan calon murid.',
                icon: 'clipboard',
                url: '/admin/panduan/panitia',
                mine: false,
                sections: [{ id: 'kartu', title: 'Mencetak kartu', text: 'Tekan Cetak kartu.' }],
            },
        ],
        locked: [{ slug: 'bendahara', title: 'Panduan Bendahara', description: 'Pembayaran.', icon: 'wallet-01' }],
        public: [
            {
                slug: 'calon-murid',
                title: 'Panduan Calon Murid dan Orang Tua',
                description: 'Cara mendaftar.',
                icon: 'school',
                url: '/panduan/calon-murid',
            },
        ],
        ...overrides,
    };
}

afterEach(() => resetPage());

describe('Panduan/Admin/Index', () => {
    it('lists own guides first, other readable guides, locked guides without a link and the public guide', () => {
        setPage({ props: props() });
        render(<Index />);

        const mine = screen.getByTestId('panduan-saya');
        expect(within(mine).getByRole('heading', { name: 'Panduan untuk peran Anda' })).toBeInTheDocument();
        expect(within(mine).getByRole('link', { name: /Panduan Petugas Tes/ })).toHaveAttribute(
            'href',
            '/admin/panduan/petugas-tes',
        );
        expect(within(mine).getByText('2 bagian')).toBeInTheDocument();
        expect(within(screen.getByTestId('panduan-lain')).getByRole('link', { name: /Panduan Panitia/ })).toBeVisible();

        const locked = screen.getByTestId('panduan-terkunci');
        expect(within(locked).getByText('Panduan Bendahara')).toBeInTheDocument();
        expect(within(locked).queryByRole('link')).not.toBeInTheDocument();
        expect(within(locked).getByText('Khusus peran ini')).toBeInTheDocument();

        expect(within(screen.getByTestId('panduan-umum')).getByRole('link', { name: /Calon Murid/ })).toHaveAttribute(
            'href',
            '/panduan/calon-murid',
        );
    });

    it('searches across every readable guide and links to the matching section', async () => {
        const user = userEvent.setup();
        setPage({ props: props() });
        render(<Index />);

        await user.type(screen.getByRole('searchbox', { name: 'Cari di semua panduan Anda' }), 'cetak');

        const results = screen.getByTestId('panduan-hasil');
        const links = within(results).getAllByRole('link');
        expect(links).toHaveLength(1);
        expect(links[0]).toHaveAttribute('href', '/admin/panduan/panitia#kartu');
        expect(links[0]).toHaveTextContent('Panduan Panitia');
        expect(within(results).getAllByText(/cetak/i, { selector: 'mark' }).length).toBeGreaterThan(0);
        expect(screen.queryByTestId('panduan-saya')).not.toBeInTheDocument();
        expect(screen.getByText('1 bagian cocok.')).toBeInTheDocument();

        await user.clear(screen.getByRole('searchbox'));
        await user.type(screen.getByRole('searchbox'), 'tidak ada kata ini');
        expect(screen.getByText('Tidak ada bagian yang cocok.')).toBeInTheDocument();
        expect(screen.queryByTestId('panduan-hasil')).not.toBeInTheDocument();
    });

    it('explains when the user has no guide', () => {
        setPage({ props: props({ guides: [] }) });
        render(<Index />);

        expect(screen.getByTestId('panduan-empty')).toHaveTextContent('Belum ada panduan untuk peran Anda');
        expect(screen.queryByRole('searchbox')).not.toBeInTheDocument();
    });

    it('cuts long section text around the first match', () => {
        const text = `${'awal '.repeat(60)}kartu peserta ${'akhir '.repeat(60)}`.trim();
        const part = excerpt(text, ['kartu'], 80);

        expect(part.startsWith('… ')).toBe(true);
        expect(part.endsWith(' …')).toBe(true);
        expect(part).toContain('kartu peserta');
        expect(excerpt('Pendek saja.', ['kartu'])).toBe('Pendek saja.');
    });
});
