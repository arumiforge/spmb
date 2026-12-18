import { screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';
import '@/components/spmb/test-dom';
import { renderPage } from '@/test/inertia';

import Show from './Show';
import type { SchoolDetail, ShowProps } from './types';

// Translations are not loaded here: missing keys show as the key itself, which the tests look for.

function props(school: Partial<SchoolDetail> = {}): ShowProps {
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
});
