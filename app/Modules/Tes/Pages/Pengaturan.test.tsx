import { render, screen, waitFor } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import '@/components/spmb/test-dom';
import { resetPage, router, setPage } from '@/components/spmb/test-inertia';

import Pengaturan from './Pengaturan';

vi.mock('@inertiajs/react', () => import('@/components/spmb/test-inertia'));

beforeEach(() => {
    router.visit.mockReset();
    setPage({
        props: {
            values: {
                scheduleVisible: true,
                instructions: 'Datang 30 menit sebelum tes.',
                eligibleStatuses: ['registered', 'verified'],
                requireCompleteDocuments: false,
                defaultDurationMinutes: '120',
            },
            statuses: [
                { value: 'registered', label: 'Terdaftar' },
                { value: 'verified', label: 'Sudah diperiksa' },
            ],
            limits: { instructions: 500, durationMin: 30, durationMax: 480 },
            action: '/admin/pengaturan/tes',
        },
    });
});
afterEach(() => resetPage());

describe('Tes/Pengaturan', () => {
    it('sends the settings', async () => {
        const user = userEvent.setup();
        render(<Pengaturan />);

        await user.click(screen.getByRole('switch', { name: /TesJadwal.scheduleVisible/ }));
        await user.click(screen.getByRole('checkbox', { name: 'Terdaftar' }));
        await user.click(screen.getByRole('button', { name: /TesJadwal.settingsSave/ }));

        await waitFor(() => expect(router.visit).toHaveBeenCalledTimes(1));
        const [url, options] = router.visit.mock.calls[0] as unknown as [string, Record<string, unknown>];
        expect(url).toBe('/admin/pengaturan/tes');
        expect(options).toMatchObject({
            forceFormData: true,
            data: { scheduleVisible: false, eligibleStatuses: ['verified'], defaultDurationMinutes: '120' },
        });
    });

    it('needs at least one status', async () => {
        const user = userEvent.setup();
        render(<Pengaturan />);

        await user.click(screen.getByRole('checkbox', { name: 'Terdaftar' }));
        await user.click(screen.getByRole('checkbox', { name: 'Sudah diperiksa' }));
        await user.click(screen.getByRole('button', { name: /TesJadwal.settingsSave/ }));

        expect(await screen.findByText('TesJadwal.eligibleNone')).toBeInTheDocument();
        expect(router.visit).not.toHaveBeenCalled();
    });
});
