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
            values: { availableWhen: 'immediately', headerText: 'Kartu Pendaftaran Murid Baru', footerNote: '' },
            options: ['immediately', 'verified'],
            limits: { headerText: 80, footerNote: 150 },
            action: '/admin/pengaturan/kartu',
        },
    });
});
afterEach(() => resetPage());

describe('Kartu/Pengaturan', () => {
    it('sends the chosen rule and texts', async () => {
        const user = userEvent.setup();
        render(<Pengaturan />);

        await user.click(screen.getByRole('radio', { name: /Kartu.availableVerified/ }));
        await user.type(screen.getByRole('textbox', { name: /Kartu.footerNote/ }), 'Bawa pensil.');
        await user.click(screen.getByRole('button', { name: /Kartu.save/ }));

        await waitFor(() => expect(router.visit).toHaveBeenCalledTimes(1));
        const [url, options] = router.visit.mock.calls[0] as unknown as [string, Record<string, unknown>];
        expect(url).toBe('/admin/pengaturan/kartu');
        expect(options).toMatchObject({
            forceFormData: true,
            data: { availableWhen: 'verified', headerText: 'Kartu Pendaftaran Murid Baru', footerNote: 'Bawa pensil.' },
        });
    });

    it('needs a card title', async () => {
        const user = userEvent.setup();
        render(<Pengaturan />);

        await user.clear(screen.getByRole('textbox', { name: /Kartu.headerText/ }));
        await user.click(screen.getByRole('button', { name: /Kartu.save/ }));

        expect(await screen.findByText('Kartu.headerTextRequired')).toBeInTheDocument();
        expect(router.visit).not.toHaveBeenCalled();
    });
});
