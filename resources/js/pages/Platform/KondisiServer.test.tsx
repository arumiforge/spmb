import { screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';
import { renderPage } from '@/test/inertia';

import KondisiServer, { type KondisiServerProps } from './KondisiServer';

const t = {
    PlatformServer: {
        unknown: 'Tidak terbaca',
        services: {
            names: { central: 'Database pusat', ssr: 'Server SSR (Node)' },
            status: { ok: 'Normal', fail: 'Gagal', skip: 'Tidak dipakai' },
            milliseconds: '{0} ms',
        },
        queues: {
            status: { running: 'Berjalan', paused: 'Dijeda', inactive: 'Tidak berjalan', unknown: 'Tidak terbaca' },
        },
        migrations: {
            status: { ok: 'Terbaru', behind: 'Tertinggal', unknown: 'Tidak terbaca' },
            pending: '{0} migrasi belum dijalankan',
        },
        backups: { configured: 'Sudah diatur', notConfigured: 'Belum diatur' },
    },
};

const props: KondisiServerProps = {
    versions: {
        php: '8.5.1',
        laravel: '13.2.0',
        postgresql: '18.1',
        valkey: null,
        release: 'v1.0.0',
        environment: 'production',
    },
    services: [
        { key: 'central', status: 'ok', milliseconds: 4 },
        { key: 'ssr', status: 'fail', milliseconds: 2001 },
    ],
    queues: { horizon: 'paused', queues: [{ name: 'pdf', pending: 3, failed: null }] },
    backups: { pgbackrest: true, r2: false },
    disk: { free: 10 * 1024 ** 3, total: 40 * 1024 ** 3 },
    migrations: {
        central: { status: 'ok', pending: 0 },
        reference: { status: 'unknown', pending: null },
        schools: [
            { name: 'Sekolah Satu', status: 'ok', pending: 0 },
            { name: 'Sekolah Dua', status: 'behind', pending: 2 },
        ],
    },
    checkedAt: '2027-01-07T03:00:00+00:00',
};

describe('Platform/KondisiServer', () => {
    it("shows versions, services, queues, backups and each school's migrations", async () => {
        await renderPage(
            'Platform/KondisiServer',
            KondisiServer as never,
            { ...sharedProps({ t }), title: 'Kondisi server', ...props },
            '/kondisi-server',
        );

        expect(screen.getByText('8.5.1')).toBeInTheDocument();
        expect(screen.getByText('Database pusat')).toBeInTheDocument();
        expect(screen.getByText('2001 ms')).toBeInTheDocument();
        expect(screen.getByText('Gagal')).toBeInTheDocument();
        expect(screen.getByText('Dijeda')).toBeInTheDocument();
        expect(screen.getByText('Sudah diatur')).toBeInTheDocument();
        expect(screen.getByText('Sekolah Dua')).toBeInTheDocument();
        expect(screen.getByText('2 migrasi belum dijalankan')).toBeInTheDocument();
        expect(screen.getAllByText('Tidak terbaca').length).toBeGreaterThan(0);
    });
});
