import { screen } from '@testing-library/react';
import type { ComponentType } from 'react';
import { describe, expect, it } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';
import '@/components/spmb/test-dom';
import { renderPage } from '@/test/inertia';

import Dasbor, { type RegistrationSummary } from './Dasbor';

// Translations are not loaded here: missing keys show as the key itself, which the tests look for.

const summary: RegistrationSummary = {
    year: '2026/2027',
    listUrl: '/admin/pendaftar',
    total: 12,
    today: 3,
    documentsPending: { count: 4, url: '/admin/pendaftar?filter%5Bberkas%5D=pending' },
    duplicates: { count: 1, url: '/admin/pendaftar?filter%5Bganda%5D=1' },
    waves: [{ label: 'Gelombang 1', count: 12, url: '/admin/pendaftar?filter%5Bgelombang%5D=1' }],
    classes: [],
    statuses: [
        { value: 'registered', label: 'Terdaftar', count: 12, url: '/admin/pendaftar?filter%5Bstatus%5D=registered' },
    ],
};

function show(registrations: RegistrationSummary | null) {
    return renderPage(
        'Dasbor',
        // Inertia hands the page its props; the helper's type only knows prop-less pages.
        Dasbor as unknown as ComponentType,
        { ...sharedProps(), title: 'Dasbor', name: 'Ani', checklist: null, registrations },
        '/dasbor',
    );
}

describe('Dasbor', () => {
    it("shows this year's registration numbers, each linking to the filtered list", async () => {
        await show(summary);

        expect(screen.getByRole('heading', { level: 2, name: /Dasbor\.registrationsTitle/ })).toBeInTheDocument();
        expect(screen.getByRole('link', { name: /Dasbor\.queueTitle\s*4/ })).toHaveAttribute(
            'href',
            '/admin/pendaftar?filter%5Bberkas%5D=pending',
        );
        expect(screen.getByRole('link', { name: /Dasbor\.tiles\.duplicates\s*1/ })).toHaveAttribute(
            'href',
            '/admin/pendaftar?filter%5Bganda%5D=1',
        );
        expect(screen.getByRole('link', { name: /Gelombang 1/ })).toHaveAttribute(
            'href',
            '/admin/pendaftar?filter%5Bgelombang%5D=1',
        );
        expect(screen.getByText('Dasbor.classesEmpty')).toBeInTheDocument();
    });

    it('shows no registration numbers to staff who may not see them', async () => {
        await show(null);

        expect(screen.queryByText('Dasbor.registrationsTitle')).not.toBeInTheDocument();
        expect(screen.getByText('Akun.dasborWelcome')).toBeInTheDocument();
    });
});
