import { render, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { beforeEach, describe, expect, it, vi } from 'vitest';

import '@/components/spmb/test-dom';

import Jadwal from './Jadwal';
import { jadwalProps, links, wave } from './situs/test-fixtures';

const page = vi.hoisted(() => ({ props: {} as Record<string, unknown>, flash: {} as Record<string, unknown> }));

vi.mock('@inertiajs/react', () => ({
    usePage: () => page,
    router: { on: vi.fn(() => () => {}) },
    Head: () => null,
    Link: ({ children, ...props }: { children: React.ReactNode }) => <a {...props}>{children}</a>,
}));

function show(...args: Parameters<typeof jadwalProps>) {
    page.props = jadwalProps(...args) as unknown as Record<string, unknown>;

    return render(<Jadwal />);
}

describe('Situs/Jadwal', () => {
    beforeEach(() => {
        page.flash = {};
    });

    it('shows the crumbs, the one h1, the academic year and the open banner with Daftar', () => {
        show();

        expect(screen.getByRole('navigation', { name: 'Breadcrumb' })).toHaveTextContent('Jadwal Pendaftaran');
        expect(screen.getAllByRole('heading', { level: 1 })).toHaveLength(1);
        expect(screen.getByRole('heading', { level: 1 })).toHaveTextContent('Jadwal Pendaftaran');
        expect(screen.getByText('Tahun Ajaran 2027/2028')).toBeInTheDocument();
        const notice = screen.getByTestId('registration-notice');
        expect(notice).toHaveAttribute('data-state', 'open');
        expect(notice).toHaveTextContent('Gelombang 1 sedang dibuka sampai 27 Februari 2027.');
        expect(within(notice).getByTestId('banner-register')).toHaveAttribute('href', '/daftar');
    });

    it('shows the banner without Daftar while the online form is off', () => {
        show({
            banner: { state: 'offline', text: 'Pendaftaran online sedang ditutup. Silakan datang ke sekolah.' },
            links: links({ register: null }),
        });

        expect(screen.getByTestId('registration-notice')).toHaveAttribute('data-state', 'offline');
        expect(screen.queryByTestId('banner-register')).not.toBeInTheDocument();
    });

    it('shows each wave with all its dates', () => {
        show({
            waves: [
                wave({ id: 1, name: 'Gelombang Awal', status: 'selesai' }),
                wave({ id: 2, name: 'Gelombang Utama', status: 'aktif' }),
                wave({
                    id: 3,
                    name: 'Gelombang Akhir',
                    status: 'belum_dibuka',
                    quota: null,
                    test: null,
                    announcement: null,
                    reregistration: null,
                }),
                wave({ id: 4, name: 'Gelombang Khusus', status: 'ditutup' }),
            ],
        });

        const cards = screen.getAllByTestId('wave-card');
        expect(cards.map((card) => within(card).getByTestId('wave-status').textContent)).toEqual([
            'Selesai',
            'Sedang dibuka',
            'Akan dibuka',
            'Sudah ditutup',
        ]);
        expect(within(cards[1]!).getByRole('heading', { level: 2 })).toHaveTextContent('Gelombang Utama');
        expect(cards[1]!.className).toContain('ring-primary');
        expect(cards[1]).toHaveTextContent('4 Januari 2027, 00.00 WIB');
        expect(cards[1]).toHaveTextContent('27 Februari 2027, 23.59 WIB');
        expect(cards[1]).toHaveTextContent('120 murid');
        expect(cards[1]).toHaveTextContent('6 Maret 2027');
        expect(cards[1]).toHaveTextContent('13 Maret 2027, 08.00 WIB');
        expect(cards[1]).toHaveTextContent('15 Maret 2027 – 20 Maret 2027');

        // D-121: no test date yet is "akan diinformasikan"; no quota row without a limit.
        expect(cards[2]).toHaveTextContent('Akan diinformasikan melalui website resmi SPMB');
        expect(cards[2]).toHaveTextContent('Pengumuman hasilAkan diinformasikan');
        expect(cards[2]).not.toHaveTextContent('Kuota');
        expect(screen.getByText('Semua waktu dalam WIB.')).toBeInTheDocument();
    });

    it('shows the empty state without waves', () => {
        show({ waves: [], banner: { state: 'closed', text: 'Pendaftaran belum dibuka.' } });

        expect(screen.getByTestId('waves-empty')).toHaveTextContent('Jadwal belum diumumkan');
        expect(screen.queryByTestId('wave-card')).not.toBeInTheDocument();
        expect(screen.queryByText('Semua waktu dalam WIB.')).not.toBeInTheDocument();
        expect(screen.getByTestId('action-requirements')).toHaveAttribute('href', '/persyaratan');
    });

    it('keeps a short description open and folds a long one after hydration', async () => {
        const user = userEvent.setup();
        const long = 'Bawa map biru dan fotokopi berkas. '.repeat(10).trim();
        show({
            waves: [
                wave({ id: 1, description: 'Baris pertama.\nBaris kedua.' }),
                wave({ id: 2, name: 'Gelombang 2', description: long }),
            ],
        });

        const [short, folded] = screen.getAllByTestId('wave-card') as [HTMLElement, HTMLElement];
        expect(short).toHaveTextContent('Baris pertama.');
        expect(within(short).queryByRole('button')).not.toBeInTheDocument();
        const toggle = within(folded).getByRole('button', { name: /Lihat selengkapnya/ });
        expect(toggle).toHaveAttribute('aria-expanded', 'false');
        expect(folded.querySelector('.line-clamp-3')).not.toBeNull();
        await user.click(toggle);
        expect(toggle).toHaveAttribute('aria-expanded', 'true');
        expect(folded.querySelector('.line-clamp-3')).toBeNull();
    });

    it('offers the requirements and Cek Status, leaving out pages that are off', () => {
        const { unmount } = show();
        expect(screen.getByTestId('action-requirements')).toHaveAttribute('href', '/persyaratan');
        expect(screen.getByTestId('action-check-status')).toHaveAttribute('href', '/cek-status');
        unmount();

        show({ links: links({ requirements: null, checkStatus: null }) });
        expect(screen.queryByTestId('action-requirements')).not.toBeInTheDocument();
        expect(screen.queryByTestId('action-check-status')).not.toBeInTheDocument();
    });

    it('reads right to left in Arabic', () => {
        page.props = jadwalProps({}, { ar: true }) as unknown as Record<string, unknown>;
        render(
            <div dir="rtl">
                <Jadwal />
            </div>,
        );

        expect(screen.getByRole('heading', { level: 1 })).toHaveTextContent('جدول التسجيل');
        expect(screen.getByTestId('wave-status')).toHaveTextContent('مفتوح الآن');
        expect(screen.getByTestId('banner-register')).toHaveTextContent('سجّل الآن');
    });
});
