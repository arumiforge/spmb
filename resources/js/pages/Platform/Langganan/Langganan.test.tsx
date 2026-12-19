import { screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { describe, expect, it } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';
import '@/components/spmb/test-dom';
import { renderPage } from '@/test/inertia';

import Show from './Show';
import { addMonths } from './subscription-form';
import type { ShowProps, SubscriptionSummary } from './types';

// Translations are not loaded here: missing keys show as the key itself, which the tests look for.

const SUBSCRIPTION: SubscriptionSummary = {
    status: 'active',
    statusLabel: 'Aktif',
    planId: 'p1',
    plan: 'Dasar',
    startsOn: '2026-07-01',
    endsOn: '2027-06-30',
    statusSince: '2026-07-01',
    held: true,
    heldSince: '2027-06-01',
    holdReason: 'Gelombang 1',
};

// `title` and `description` are the layout's page props; the action dialogs must not take them over.
function props(overrides: Partial<ShowProps> = {}): ShowProps & { title: string; description: string } {
    return {
        school: { id: 's1', slug: 'contoh', name: 'Sekolah Contoh', status: 'active', plan: 'Dasar' },
        subscription: SUBSCRIPTION,
        events: [
            {
                id: 'e1',
                type: 'extended',
                typeLabel: 'Diperpanjang',
                fromStatus: 'Aktif',
                toStatus: 'Aktif',
                fromEndsOn: '2026-06-30',
                toEndsOn: '2027-06-30',
                fromPlan: 'Dasar',
                toPlan: 'Dasar',
                reason: 'Sudah bayar',
                actorName: 'Admin Platform',
                createdAt: '2026-07-01T08:00:00+07:00',
            },
        ],
        plans: [
            { id: 'p1', name: 'Dasar', period: 'yearly' },
            { id: 'p2', name: 'Lengkap', period: 'yearly' },
        ],
        startStatuses: [
            { value: 'trial', label: 'Masa coba' },
            { value: 'active', label: 'Aktif' },
        ],
        today: '2026-12-19',
        title: 'Sekolah Contoh',
        description: 'Halaman langganan',
        abilities: { start: false, extend: true, changePlan: true, suspend: true, activate: false, archive: false },
        breadcrumbs: [],
        ...overrides,
    };
}

describe('Platform/Langganan/Show', () => {
    it('shows the subscription, the held marker, the billing place and the history', async () => {
        await renderPage('Platform/Langganan/Show', Show, { ...sharedProps(), ...props() }, '/langganan/contoh');

        expect(screen.getAllByText('BillingLangganan.held').length).toBeGreaterThan(0);
        expect(screen.getByText('BillingLangganan.show.billing')).toBeInTheDocument();
        expect(screen.getByText('Diperpanjang')).toBeInTheDocument();
        expect(screen.getByText(/BillingLangganan.show.reason/)).toBeInTheDocument();
        expect(screen.queryByRole('button', { name: /BillingLangganan.actions.archive/ })).not.toBeInTheDocument();
    });

    it('asks for a reason before an action', async () => {
        const user = userEvent.setup();
        await renderPage('Platform/Langganan/Show', Show, { ...sharedProps(), ...props() }, '/langganan/contoh');

        await user.click(screen.getByRole('button', { name: /BillingLangganan.actions.suspend$/ }));
        expect(await screen.findByRole('dialog')).toBeInTheDocument();
        expect(screen.getByLabelText(/BillingLangganan.fields.reason/)).toBeInTheDocument();
    });

    it('offers only "start" to a school without a subscription', async () => {
        await renderPage(
            'Platform/Langganan/Show',
            Show,
            {
                ...sharedProps(),
                ...props({
                    subscription: null,
                    events: [],
                    abilities: {
                        start: true,
                        extend: false,
                        changePlan: false,
                        suspend: false,
                        activate: false,
                        archive: false,
                    },
                }),
            },
            '/langganan/contoh',
        );

        expect(screen.getByText('BillingLangganan.show.noneTitle')).toBeInTheDocument();
        expect(screen.getAllByRole('button', { name: /BillingLangganan.actions/ })).toHaveLength(1);

        // The dialog keeps its own title, not the page's.
        await userEvent.setup().click(screen.getByRole('button', { name: /BillingLangganan.actions.start$/ }));
        const dialog = await screen.findByRole('dialog');
        expect(within(dialog).getByRole('heading', { name: 'BillingLangganan.actions.start' })).toBeInTheDocument();
    });

    it('suggests an end date one period later', () => {
        expect(addMonths('2026-07-01', 12)).toBe('2027-06-30');
        expect(addMonths('2026-12-19', 1)).toBe('2027-01-18');
    });
});
