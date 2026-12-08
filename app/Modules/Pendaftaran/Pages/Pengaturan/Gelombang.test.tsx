import { render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { beforeEach, describe, expect, it, vi } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';

import Gelombang, { type WaveRow } from './Gelombang';

const page = vi.hoisted(() => ({ props: {} as Record<string, unknown>, flash: {} }));
const router = vi.hoisted(() => ({ visit: vi.fn(), post: vi.fn(), get: vi.fn() }));

vi.mock('@inertiajs/react', () => ({ usePage: () => page, router, Head: () => null }));
vi.stubGlobal(
    'ResizeObserver',
    class {
        observe() {}
        unobserve() {}
        disconnect() {}
    },
);

const t = {
    Pendaftaran: {
        waveStatus: { aktif: 'Dibuka', belum_dibuka: 'Belum dibuka' },
        waves: { nameDefault: 'Gelombang {0}', quotaModes: { online_limit: 'Batasi online' } },
    },
};

const wave: WaveRow = {
    id: 1,
    number: 1,
    name: 'Gelombang 1',
    name_en: '',
    name_ar: '',
    description: '',
    description_en: '',
    description_ar: '',
    quota: 120,
    quota_mode: 'close',
    online_quota: null,
    test_schedule_pending: false,
    is_active: true,
    registrations: 30,
    status: 'aktif',
    opens_label: '1 Januari 2027, 08.00 WIB',
    closes_label: '31 Januari 2027, 23.59 WIB',
    opens_at: '2027-01-01T08:00',
    closes_at: '2027-01-31T23:59',
    announcement_at: '',
    reregistration_starts_at: '',
    reregistration_ends_at: '',
    deletable: false,
    update_url: '/admin/pengaturan/gelombang/1',
    delete_url: '/admin/pengaturan/gelombang/1/hapus',
};

describe('Gelombang page', () => {
    beforeEach(() => {
        router.visit.mockReset();
        page.props = {
            ...sharedProps({ t }),
            years: [{ id: 1, code: '2027/2028', is_current: true }],
            year: { id: 1, code: '2027/2028' },
            waves: [wave],
            next_number: 2,
            quota_modes: ['none', 'close', 'online_limit'],
            locales: [],
            index_url: '/admin/pengaturan/gelombang',
            create_url: '/admin/pengaturan/gelombang',
        };
    });

    it('lists the waves with times and status', () => {
        render(<Gelombang />);

        expect(screen.getByText('1 Januari 2027, 08.00 WIB')).toBeInTheDocument();
        expect(screen.getByText('Dibuka')).toBeInTheDocument();
    });

    it('checks the simple rules before sending a new wave', async () => {
        const user = userEvent.setup();
        render(<Gelombang />);

        await user.click(screen.getByRole('button', { name: 'Pendaftaran.waves.add' }));
        expect(screen.getByRole('spinbutton', { name: /Pendaftaran.waves.number/ })).toHaveValue(2);
        expect(screen.getByRole('textbox', { name: 'Pendaftaran.waves.name' })).toHaveValue('Gelombang 2');
        expect(screen.queryByRole('spinbutton', { name: /Pendaftaran.waves.onlineQuota/ })).not.toBeInTheDocument();

        await user.click(screen.getByRole('radio', { name: /Batasi online/ }));
        expect(screen.getByRole('spinbutton', { name: /Pendaftaran.waves.onlineQuota/ })).toBeInTheDocument();

        await user.click(screen.getByRole('button', { name: 'Pendaftaran.save' }));
        expect(await screen.findAllByText('Pendaftaran.waveRules.time')).toHaveLength(2);
        expect(screen.getByText('Pendaftaran.waves.onlineQuotaNeeded')).toBeInTheDocument();
        expect(router.visit).not.toHaveBeenCalled();
    });
});
