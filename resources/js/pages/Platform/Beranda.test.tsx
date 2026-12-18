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
};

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
});
