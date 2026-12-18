import { router } from '@inertiajs/react';
import { screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, describe, expect, it, vi } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';
import '@/components/spmb/test-dom';
import { renderPage } from '@/test/inertia';

import { normalizeHost } from './domain-form';
import Index from './Index';
import type { DomainPageProps, DomainRow } from './types';

// Translations are not loaded here: missing keys show as the key itself, which the tests look for.

function domain(overrides: Partial<DomainRow> = {}): DomainRow {
    return {
        id: 7,
        host: 'spmb.contoh.sch.id',
        isPrimary: false,
        status: 'failed',
        checkedAt: '2026-12-01T08:00:00+07:00',
        items: [
            { key: 'resolves', label: 'Dikenali DNS', state: 'ok', hint: null },
            { key: 'zone', label: 'Ada di Cloudflare', state: 'failed', hint: 'Tambahkan domainnya ke akun.' },
            { key: 'dns', label: 'DNS ke tunnel', state: 'skipped', hint: 'Dilewati.' },
        ],
        history: [{ id: 1, ok: false, checkedAt: '2026-12-01T08:00:00+07:00', failed: ['Ada di Cloudflare'] }],
        ...overrides,
    };
}

function props(overrides: Partial<DomainPageProps> = {}): DomainPageProps {
    return {
        school: { slug: 'contoh', name: 'Sekolah Contoh' },
        cloudflare: { configured: true, target: 'abc.cfargotunnel.com' },
        proofPath: '/.well-known/spmb-sekolah',
        domains: [domain({ id: 1, host: 'contoh.portal.test', isPrimary: true, status: 'ok' }), domain()],
        ...overrides,
    };
}

function lastVisit(visit: { mock: { calls: Parameters<typeof router.visit>[] } }) {
    const call = visit.mock.calls.at(-1);

    return { url: call?.[0], options: call?.[1] ?? {} };
}

afterEach(() => {
    vi.restoreAllMocks();
});

describe('normalizeHost', () => {
    it('keeps only the host of a pasted address', () => {
        expect(normalizeHost(' HTTPS://Spmb.Contoh.sch.id:443/daftar?x=1 ')).toBe('spmb.contoh.sch.id');
        expect(normalizeHost('spmb.contoh.sch.id.')).toBe('spmb.contoh.sch.id');
    });
});

describe('Platform/Domain/Index', () => {
    it('shows each domain with its checklist, hints and history, and actions only where they apply', async () => {
        await renderPage('Platform/Domain/Index', Index, { ...sharedProps(), ...props() }, '/sekolah/contoh/domain');

        expect(screen.getByText('contoh.portal.test')).toBeInTheDocument();
        expect(screen.getAllByText('Tambahkan domainnya ke akun.')).toHaveLength(2);
        expect(screen.getAllByRole('button', { name: 'PlatformDomain.page.checkNow' })).toHaveLength(2);
        expect(screen.getAllByRole('button', { name: 'PlatformDomain.page.connect' })).toHaveLength(2);
        // The primary domain cannot be removed or made primary again.
        expect(screen.getAllByRole('button', { name: 'PlatformDomain.page.remove' })).toHaveLength(1);
        expect(screen.getAllByRole('button', { name: 'PlatformDomain.page.makePrimary' })).toHaveLength(1);
    });

    it('leads back to the school page', async () => {
        await renderPage('Platform/Domain/Index', Index, { ...sharedProps(), ...props() }, '/sekolah/contoh/domain');

        expect(screen.getByRole('link', { name: /PlatformDomain.page.backToSchool/ })).toHaveAttribute(
            'href',
            '/sekolah/contoh',
        );
    });

    it('hides the connect action and explains the manual steps without Cloudflare', async () => {
        await renderPage(
            'Platform/Domain/Index',
            Index,
            { ...sharedProps(), ...props({ cloudflare: { configured: false, target: null }, domains: [] }) },
            '/sekolah/contoh/domain',
        );

        expect(screen.getByText('PlatformDomain.page.manualStepsNoTunnel')).toBeInTheDocument();
        expect(screen.getByText('PlatformDomain.page.emptyTitle')).toBeInTheDocument();
        expect(screen.queryByRole('button', { name: 'PlatformDomain.page.connect' })).not.toBeInTheDocument();
    });

    it('checks a domain right away', async () => {
        const visit = vi.spyOn(router, 'visit').mockImplementation(() => undefined);
        const user = userEvent.setup();
        await renderPage('Platform/Domain/Index', Index, { ...sharedProps(), ...props() }, '/sekolah/contoh/domain');

        await user.click(screen.getAllByRole('button', { name: 'PlatformDomain.page.checkNow' })[1]!);
        expect(lastVisit(visit)).toMatchObject({
            url: '/sekolah/contoh/domain/7/periksa',
            options: { method: 'post' },
        });
    });

    it('asks before removing a domain', async () => {
        const visit = vi.spyOn(router, 'visit').mockImplementation(() => undefined);
        const user = userEvent.setup();
        await renderPage('Platform/Domain/Index', Index, { ...sharedProps(), ...props() }, '/sekolah/contoh/domain');

        await user.click(screen.getByRole('button', { name: 'PlatformDomain.page.remove' }));
        const dialog = await screen.findByRole('alertdialog');
        expect(visit).not.toHaveBeenCalled();
        await user.click(within(dialog).getByRole('button', { name: 'PlatformDomain.page.remove' }));

        await waitFor(() => expect(visit).toHaveBeenCalled());
        expect(lastVisit(visit)).toMatchObject({ url: '/sekolah/contoh/domain/7', options: { method: 'delete' } });
    });

    it('sends the bare host when a domain is added', async () => {
        const visit = vi.spyOn(router, 'visit').mockImplementation(() => undefined);
        const user = userEvent.setup();
        await renderPage('Platform/Domain/Index', Index, { ...sharedProps(), ...props() }, '/sekolah/contoh/domain');

        await user.type(screen.getByLabelText(/PlatformDomain.fields.host/), 'https://Baru.Contoh.sch.id/');
        await user.click(screen.getByRole('button', { name: 'PlatformDomain.page.addSubmit' }));

        await waitFor(() => expect(visit).toHaveBeenCalled());
        expect(lastVisit(visit)).toMatchObject({
            url: '/sekolah/contoh/domain',
            options: { method: 'post', data: { host: 'baru.contoh.sch.id' } },
        });
    });
});
