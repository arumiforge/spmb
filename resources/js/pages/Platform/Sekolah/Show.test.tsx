import { screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { describe, expect, it } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';
import '@/components/spmb/test-dom';
import { renderPage } from '@/test/inertia';

import Show from './Show';
import type { SchoolDetail, ShowProps } from './types';

// Translations are not loaded here: missing keys show as the key itself, which the tests look for.

function props(school: Partial<SchoolDetail> = {}, subscription: ShowProps['subscription'] = null): ShowProps {
    return {
        school: {
            id: '1',
            slug: 'contoh',
            name: 'Sekolah Contoh',
            status: 'active',
            domain: 'contoh.portal.test',
            plan: null,
            createdAt: '2026-12-01T08:00:00+07:00',
            database: 'spmb_s_contoh',
            domains: [
                { host: 'contoh.portal.test', primary: true, status: 'ok' },
                { host: 'spmb.contoh.sch.id', primary: false, status: 'pending' },
            ],
            ...school,
        },
        checklist: [],
        run: null,
        subscription,
        abilities: { suspend: true, activate: false, archive: true },
        breadcrumbs: [],
    };
}

describe('Platform/Sekolah/Show', () => {
    it('links the domain card and every domain to the domain page', async () => {
        await renderPage('Platform/Sekolah/Show', Show, { ...sharedProps(), ...props() }, '/sekolah/contoh');

        expect(screen.getByRole('link', { name: /PlatformSekolah.show.manageDomains/ })).toHaveAttribute(
            'href',
            '/sekolah/contoh/domain',
        );
        const links = screen.getAllByRole('link', { name: 'PlatformSekolah.show.domainLink' });
        expect(links).toHaveLength(2);
        expect(links.map((link) => link.getAttribute('href'))).toEqual([
            '/sekolah/contoh/domain',
            '/sekolah/contoh/domain',
        ]);
    });

    it('spins the icon of the running step', async () => {
        const step = { label: 'Langkah', startedAt: null, finishedAt: null, message: null, error: null };
        const { container } = await renderPage(
            'Platform/Sekolah/Show',
            Show,
            {
                ...sharedProps(),
                ...props({ status: 'provisioning' }),
                run: {
                    status: 'running',
                    open: true,
                    currentStep: 'migrate',
                    startedBy: null,
                    startedAt: null,
                    finishedAt: null,
                    canRetry: false,
                    canRevealPassword: false,
                    adminName: null,
                    steps: [
                        { ...step, key: 'database', status: 'done' },
                        { ...step, key: 'migrate', status: 'running' },
                        { ...step, key: 'roles', status: 'pending' },
                    ],
                },
            },
            '/sekolah/contoh',
        );

        const icon = (key: string) => container.querySelector(`li[data-step="${key}"] svg`);
        expect(icon('migrate')).toHaveClass('animate-spin', 'text-muted-foreground');
        expect(icon('roles')).not.toHaveClass('animate-spin');
        expect(icon('database')).toHaveClass('text-emerald-600');
    });

    it('still offers the domain page when the school has no domain yet', async () => {
        await renderPage(
            'Platform/Sekolah/Show',
            Show,
            { ...sharedProps(), ...props({ domain: null, domains: [] }) },
            '/sekolah/contoh',
        );

        expect(screen.getByText('PlatformSekolah.list.noDomain')).toBeInTheDocument();
        expect(screen.getByRole('link', { name: /PlatformSekolah.show.manageDomains/ })).toHaveAttribute(
            'href',
            '/sekolah/contoh/domain',
        );
    });

    it('shows the subscription and asks for a reason when the status changes through it', async () => {
        const subscription: NonNullable<ShowProps['subscription']> = {
            status: 'active',
            statusLabel: 'Aktif',
            endsOn: '2027-06-30',
            held: false,
            reasonRequired: true,
            path: '/langganan/contoh',
        };
        const user = userEvent.setup();
        await renderPage(
            'Platform/Sekolah/Show',
            Show,
            { ...sharedProps(), ...props({}, subscription) },
            '/sekolah/contoh',
        );

        expect(screen.getByText('Aktif')).toBeInTheDocument();
        expect(screen.getByRole('link', { name: /PlatformSekolah.subscription.open/ })).toHaveAttribute(
            'href',
            '/langganan/contoh',
        );

        await user.click(screen.getByRole('button', { name: /PlatformSekolah.actions.suspend$/ }));
        expect(await screen.findByLabelText(/PlatformSekolah.actions.reason/)).toBeInTheDocument();
    });

    it('links to the subscription page even without a subscription', async () => {
        await renderPage('Platform/Sekolah/Show', Show, { ...sharedProps(), ...props() }, '/sekolah/contoh');

        expect(screen.getByText('PlatformSekolah.subscription.none')).toBeInTheDocument();
        expect(screen.getByRole('link', { name: /PlatformSekolah.subscription.open/ })).toHaveAttribute(
            'href',
            '/langganan/contoh',
        );
    });
});
