import { screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';
import { renderPage } from '@/test/inertia';

import { SupportBanner } from './SupportBanner';

describe('SupportBanner', () => {
    it('shows the server message while a support session is active', async () => {
        await renderPage('Probe', SupportBanner, {
            ...sharedProps(),
            support: {
                title: 'Mode bantuan',
                message: 'Anda masuk sebagai tim dukungan (Rina) dengan peran Admin Sekolah.',
                platformUserName: 'Rina',
                role: 'admin-sekolah',
                roleLabel: 'Admin Sekolah',
                grantUntil: '2027-01-03T03:30:00+00:00',
                sessionId: 'x',
            },
        });

        expect(screen.getByTestId('support-banner')).toHaveTextContent('Mode bantuan.');
        expect(screen.getByTestId('support-banner')).toHaveTextContent('(Rina)');
    });

    it('renders nothing outside a support session', async () => {
        await renderPage('Probe', SupportBanner, { ...sharedProps() });

        expect(screen.queryByTestId('support-banner')).not.toBeInTheDocument();
    });
});
