import { screen, within } from '@testing-library/react';
import { describe, expect, it } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';
import { renderPage } from '@/test/inertia';

import Beranda, { type BerandaProps } from './Beranda';

const t = {
    PlatformBeranda: {
        welcome: 'Selamat datang, {0}!',
        schools: {
            title: 'Sekolah',
            all: 'Lihat semua sekolah',
            status: { active: 'Aktif', provisioning: 'Disiapkan', suspended: 'Dihentikan', archived: 'Diarsipkan' },
            filterLabel: 'Sekolah {0}',
        },
        runs: {
            title: 'Penyiapan terakhir',
            open: 'Buka {0}',
            emptyTitle: 'Belum ada penyiapan',
            state: { pending: 'Menunggu', running: 'Berjalan', failed: 'Gagal', done: 'Selesai' },
        },
        domains: {
            title: 'Domain bermasalah',
            more: '{0} domain lain',
            open: 'Buka {0}',
            notChecked: 'Belum diperiksa',
            emptyTitle: 'Semua domain baik',
        },
        links: { title: 'Pintasan', newSchool: 'Sekolah baru', server: 'Kondisi server' },
    },
    // R9 billing overview
    BillingBeranda: {
        title: 'Langganan & pembayaran',
        all: 'Lihat semua langganan',
        filterLabel: 'Langganan {0}',
        held: '{0} sekolah ditahan',
        heldNone: 'Tidak ada yang ditahan',
        ending: {
            title: 'Segera berakhir',
            endsOn: 'Berakhir {0}',
            noPlan: 'Tanpa paket',
            open: 'Buka langganan {0}',
            more: '{0} langganan lain',
            emptyTitle: 'Tidak ada yang segera berakhir',
        },
        pending: {
            title: 'Pembayaran menunggu',
            open: 'Periksa pembayaran {0}',
            all: 'Lihat semua ({0})',
            more: '{0} pembayaran lain',
            emptyTitle: 'Tidak ada pembayaran yang menunggu',
        },
        confirmed: { title: 'Diterima bulan ini', description: 'Pada {0}' },
    },
    // R9 billing overview end
};

// R9 billing overview
const billing: BerandaProps['billing'] = {
    subscriptionsUrl: '/langganan',
    paymentsUrl: '/pembayaran',
    statuses: [
        { status: 'trial', label: 'Masa coba', count: 2, url: '/langganan?filter[status]=trial' },
        { status: 'active', label: 'Aktif', count: 5, url: '/langganan?filter[status]=active' },
        { status: 'grace', label: 'Masa tenggang', count: 1, url: '/langganan?filter[status]=grace' },
        { status: 'read_only', label: 'Hanya-baca', count: 0, url: '/langganan?filter[status]=read_only' },
        { status: 'suspended', label: 'Dihentikan', count: 0, url: '/langganan?filter[status]=suspended' },
    ],
    held: 1,
    ending: {
        days: 14,
        total: 7,
        items: [
            {
                id: 'a',
                school: 'Sekolah Satu',
                plan: 'Dasar',
                endsOn: '2026-12-24',
                status: 'trial',
                statusLabel: 'Masa coba',
                url: '/langganan/satu',
            },
            {
                id: 'b',
                school: 'Sekolah Dua',
                plan: null,
                endsOn: '2026-12-30',
                status: 'active',
                statusLabel: 'Aktif',
                url: null,
            },
        ],
    },
    pending: {
        total: 3,
        url: '/pembayaran?filter[status]=pending',
        items: [
            {
                id: 9,
                school: 'Sekolah Dua',
                amount: '1500000.00',
                submittedAt: '2026-12-18T09:00:00+07:00',
                url: '/pembayaran/9',
            },
        ],
    },
    confirmedThisMonth: { amount: '2750000.00', month: '2026-12' },
};
// R9 billing overview end

function props(overrides: Partial<BerandaProps> = {}): Record<string, unknown> {
    const base: BerandaProps = {
        title: 'Beranda',
        name: 'Admin Platform',
        schools: [
            { status: 'active', count: 3 },
            { status: 'provisioning', count: 1 },
            { status: 'suspended', count: 0 },
            { status: 'archived', count: 2 },
        ],
        schoolsUrl: '/sekolah',
        runs: [
            { id: 2, status: 'failed', school: 'Sekolah Dua', url: '/sekolah/dua', at: '2026-12-01T08:00:00+07:00' },
            { id: 1, status: 'done', school: 'Sekolah Satu', url: '/sekolah/satu', at: null },
        ],
        failedDomains: {
            total: 3,
            items: [
                { id: 5, host: 'dua.example.test', school: 'Sekolah Dua', url: '/sekolah/dua/domain', checkedAt: null },
            ],
        },
        links: [
            { key: 'newSchool', url: '/sekolah/baru' },
            { key: 'server', url: '/kondisi-server' },
        ],
        // R9 billing overview
        billing,
        // R9 billing overview end
    };

    return { ...sharedProps({ t }), ...base, ...overrides };
}

describe('Platform/Beranda', () => {
    it('shows school counts that open the filtered school list', async () => {
        await renderPage('Platform/Beranda', Beranda as never, props());

        expect(screen.getByText('Selamat datang, Admin Platform!')).toBeInTheDocument();
        expect(screen.getByRole('link', { name: 'Sekolah Aktif' })).toHaveAttribute(
            'href',
            '/sekolah?filter[status]=active',
        );
        expect(screen.getByRole('link', { name: 'Sekolah Diarsipkan' })).toHaveTextContent('2');
        expect(screen.getByRole('link', { name: 'Lihat semua sekolah' })).toHaveAttribute('href', '/sekolah');
    });

    it('lists the latest runs, the failed domains and the shortcuts', async () => {
        await renderPage('Platform/Beranda', Beranda as never, props());

        const runs = within(screen.getByTestId('beranda-runs'));
        expect(runs.getByRole('link', { name: 'Buka Sekolah Dua' })).toHaveAttribute('href', '/sekolah/dua');
        expect(runs.getByText('Gagal')).toBeInTheDocument();
        expect(runs.getByText('Selesai')).toBeInTheDocument();

        const domains = within(screen.getByTestId('beranda-domains'));
        expect(domains.getByRole('link', { name: 'Buka dua.example.test' })).toHaveAttribute(
            'href',
            '/sekolah/dua/domain',
        );
        expect(domains.getByText('Belum diperiksa')).toBeInTheDocument();
        expect(screen.getByText('2 domain lain')).toBeInTheDocument();

        expect(screen.getByRole('link', { name: /Sekolah baru/ })).toHaveAttribute('href', '/sekolah/baru');
        expect(screen.getByRole('link', { name: /Kondisi server/ })).toHaveAttribute('href', '/kondisi-server');
    });

    it('shows empty states and plain tiles without the school list', async () => {
        await renderPage(
            'Platform/Beranda',
            Beranda as never,
            props({ runs: [], failedDomains: { total: 0, items: [] }, schoolsUrl: null, links: [] }),
        );

        expect(screen.getByText('Belum ada penyiapan')).toBeInTheDocument();
        expect(screen.getByText('Semua domain baik')).toBeInTheDocument();
        expect(screen.queryByTestId('beranda-runs')).not.toBeInTheDocument();
        expect(screen.queryByRole('link', { name: 'Sekolah Aktif' })).not.toBeInTheDocument();
        expect(screen.queryByText('Pintasan')).not.toBeInTheDocument();
    });

    // R9 billing overview
    it('shows subscriptions per status, the ending subscriptions and the waiting payments', async () => {
        await renderPage('Platform/Beranda', Beranda as never, props());

        expect(screen.getByRole('link', { name: 'Langganan Masa coba' })).toHaveAttribute(
            'href',
            '/langganan?filter[status]=trial',
        );
        expect(screen.getByRole('link', { name: 'Langganan Aktif' })).toHaveTextContent('5');
        expect(screen.getByRole('link', { name: 'Lihat semua langganan' })).toHaveAttribute('href', '/langganan');
        expect(screen.getByTestId('beranda-ditahan')).toHaveTextContent('1 sekolah ditahan');
        expect(screen.getByTestId('beranda-diterima').textContent?.replace(/\s/g, ' ')).toBe('Rp 2.750.000');

        const ending = within(screen.getByTestId('beranda-berakhir'));
        expect(ending.getByRole('link', { name: 'Buka langganan Sekolah Satu' })).toHaveAttribute(
            'href',
            '/langganan/satu',
        );
        expect(ending.getByText('Sekolah Dua')).toBeInTheDocument();
        expect(ending.queryByRole('link', { name: 'Buka langganan Sekolah Dua' })).not.toBeInTheDocument();
        expect(ending.getByText(/Tanpa paket/)).toBeInTheDocument();
        expect(screen.getByText('5 langganan lain')).toBeInTheDocument();

        const pending = within(screen.getByTestId('beranda-menunggu'));
        expect(pending.getByRole('link', { name: 'Periksa pembayaran Sekolah Dua' })).toHaveAttribute(
            'href',
            '/pembayaran/9',
        );
        expect(screen.getByText('2 pembayaran lain')).toBeInTheDocument();
        expect(screen.getByRole('link', { name: 'Lihat semua (3)' })).toHaveAttribute(
            'href',
            '/pembayaran?filter[status]=pending',
        );
    });

    it('shows billing empty states and plain tiles without the Langganan pages', async () => {
        await renderPage(
            'Platform/Beranda',
            Beranda as never,
            props({
                billing: {
                    ...billing,
                    subscriptionsUrl: null,
                    paymentsUrl: null,
                    statuses: billing.statuses.map((status) => ({ ...status, url: null })),
                    held: 0,
                    ending: { days: 14, total: 0, items: [] },
                    pending: { total: 0, url: null, items: [] },
                    confirmedThisMonth: { amount: '0.00', month: '2026-12' },
                },
            }),
        );

        expect(screen.queryByRole('link', { name: 'Langganan Aktif' })).not.toBeInTheDocument();
        expect(screen.queryByRole('link', { name: 'Lihat semua langganan' })).not.toBeInTheDocument();
        expect(screen.getByText('Tidak ada yang ditahan')).toBeInTheDocument();
        expect(screen.getByText('Tidak ada yang segera berakhir')).toBeInTheDocument();
        expect(screen.getByText('Tidak ada pembayaran yang menunggu')).toBeInTheDocument();
        expect(screen.queryByTestId('beranda-menunggu')).not.toBeInTheDocument();
    });
    // R9 billing overview end
});
