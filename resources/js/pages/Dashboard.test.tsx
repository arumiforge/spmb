import { render, screen, within } from '@testing-library/react';
import { afterEach, describe, expect, it, vi } from 'vitest';

import '@/components/spmb/test-dom';
import { resetPage, setPage } from '@/components/spmb/test-inertia';

import Dashboard, { type RegistrationBlock } from './Dashboard';
import { nextStep, percentOf, quotaPercent, sparkline } from './dashboard';

vi.mock('@inertiajs/react', () => import('@/components/spmb/test-inertia'));

const t = {
    Dasbor: {
        waves: 'Pendaftar per gelombang',
        waveQuota: '{0} / {1} kuota',
        queueTitle: 'Berkas menunggu diperiksa',
        queueCount: '{0} berkas menunggu',
        queueEmpty: 'Tidak ada berkas yang menunggu.',
        sessionsTitle: 'Sesi tes hari ini',
        sessionsEmpty: 'Tidak ada sesi tes hari ini.',
        setupTitle: 'Persiapan sistem',
        setupNext: 'Berikutnya: {0}',
        setupLeft: '{0} langkah wajib tersisa',
        tiles: { total: 'Total pendaftar', complete: 'Berkas lengkap', completeNote: '{0}% dari semua pendaftar' },
        areaNames: { status: 'Pendaftaran' },
    },
};

const registrations: RegistrationBlock = {
    year: '2027/2028',
    total: 4,
    today: 1,
    online: 3,
    offline: 1,
    complete: 1,
    duplicates: 0,
    waves: [
        {
            id: 1,
            name: 'Gelombang 1',
            dates: '1 Januari 2027 – 31 Januari 2027',
            status: 'aktif',
            statusLabel: 'Dibuka',
            quota: 10,
            count: 4,
            url: '/admin/pendaftar?filter%5Bgelombang%5D=1',
        },
    ],
    classes: [{ id: 1, name: 'Reguler', count: 4, url: '/admin/pendaftar?filter%5Bkelas%5D=1' }],
    areas: [
        {
            key: 'status',
            group: 'applicant',
            items: [{ value: 'registered', label: 'Terdaftar', count: 4, url: '/admin/pendaftar?x' }],
        },
    ],
    links: { list: '/admin/pendaftar', complete: '/admin/pendaftar?b', duplicates: '/admin/pendaftar?g', create: null },
};

function show(props: Record<string, unknown>) {
    setPage({
        props: {
            t,
            greeting: 'Selamat datang, Sari.',
            roles: ['Panitia'],
            twoFactor: { on: false, url: '/admin/profil/verifikasi-dua-langkah' },
            registrations: null,
            queue: null,
            sessions: null,
            visitors: null,
            setup: null,
            links: { guide: '/admin/panduan' },
            ...props,
        },
    });
    render(<Dashboard />);
}

afterEach(() => resetPage());

describe('App/Dashboard', () => {
    it('shows only the blocks the user received', () => {
        show({});
        expect(screen.getByText('Selamat datang, Sari.')).toBeInTheDocument();
        expect(screen.queryByText('Pendaftar per gelombang')).not.toBeInTheDocument();
        expect(screen.queryByText('Berkas menunggu diperiksa')).not.toBeInTheDocument();
        expect(screen.queryByText('Persiapan sistem')).not.toBeInTheDocument();
    });

    it('links counts to the filtered list', () => {
        show({ registrations, queue: { waiting: 3, url: '/admin/berkas' } });
        expect(screen.getByRole('link', { name: 'Gelombang 1' })).toHaveAttribute(
            'href',
            '/admin/pendaftar?filter%5Bgelombang%5D=1',
        );
        expect(screen.getByText('4 / 10 kuota')).toBeInTheDocument();
        expect(screen.getByText('25% dari semua pendaftar')).toBeInTheDocument();
        expect(within(screen.getByTestId('dasbor-antrean')).getByText('3 berkas menunggu')).toBeInTheDocument();
    });

    it('points to the next required setup step', () => {
        show({
            setup: {
                steps: [
                    { key: 'a', group: 'x', title: 'Pasang logo', hint: '', url: '/a', done: false, required: false },
                    {
                        key: 'b',
                        group: 'x',
                        title: 'Buat gelombang',
                        hint: 'h',
                        url: '/b',
                        done: false,
                        required: true,
                    },
                ],
                progress: { done: 0, total: 2, requiredLeft: 1, percent: 0 },
            },
        });
        expect(screen.getByText('Berikutnya: Buat gelombang')).toBeInTheDocument();
        expect(screen.getByText('1 langkah wajib tersisa')).toBeInTheDocument();
    });

    it('shows the re-registration card when the user received it', () => {
        show({
            reregistration: {
                year: '2027/2028',
                total: 2,
                interviewDone: 1,
                statuses: [{ value: 'sudah', label: 'Sudah daftar ulang', count: 1, url: null }],
                links: { list: '/admin/daftar-ulang/data', lookup: null },
            },
        });
        expect(screen.getByTestId('dasbor-daftar-ulang')).toBeInTheDocument();
    });

    it('says when there is no test session today', () => {
        show({ sessions: { date: '12 Desember 2026', items: [], url: null } });
        expect(screen.getByText('Tidak ada sesi tes hari ini.')).toBeInTheDocument();
    });
});

describe('dashboard helpers', () => {
    it('computes shares and the next step', () => {
        expect(percentOf(1, 4)).toBe(25);
        expect(percentOf(1, 0)).toBe(0);
        expect(quotaPercent(12, 10)).toBe(100);
        expect(nextStep([{ done: true, required: true }])).toBeNull();
        expect(nextStep([{ done: false, required: false }])).toEqual({ done: false, required: false });
        expect(sparkline([0, 2], 100, 20, 0)).toBe('0,20 100,0');
        expect(sparkline([], 100, 20, 0)).toBe('');
    });
});
