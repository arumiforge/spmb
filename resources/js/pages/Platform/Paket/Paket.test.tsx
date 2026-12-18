import { screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';
import '@/components/spmb/test-dom';
import { renderPage } from '@/test/inertia';

import Form from './Form';
import Index from './Index';
import { planDefaults, planPayload } from './plan-form';
import type { FormProps, LimitField, PlanRow } from './types';

// Translations are not loaded here: missing keys show as the key itself, which the tests look for.

const FIELDS: LimitField[] = [
    { key: 'modules', kind: 'list', default: null, options: [{ value: 'tes', label: 'Tes' }] },
    { key: 'applicants_per_year', kind: 'count', default: 500, options: [] },
    { key: 'support_access', kind: 'flag', default: true, options: [] },
];

function plan(overrides: Partial<PlanRow> = {}): PlanRow {
    return {
        id: 'p1',
        code: 'dasar',
        name: 'Dasar',
        description: null,
        price: '1500000.00',
        period: 'yearly',
        sortOrder: 0,
        retired: false,
        retiredAt: null,
        schools: 2,
        ...overrides,
    };
}

describe('Platform/Paket', () => {
    it('lists active and retired plans with the right action', async () => {
        await renderPage(
            'Platform/Paket/Index',
            Index,
            { ...sharedProps(), plans: [plan(), plan({ id: 'p2', name: 'Lama', retired: true })], breadcrumbs: [] },
            '/paket',
        );

        expect(screen.getByText('Dasar')).toBeInTheDocument();
        expect(screen.getByRole('button', { name: /BillingPaket.actions.retire/ })).toBeInTheDocument();
        expect(screen.getByRole('button', { name: /BillingPaket.actions.restore/ })).toBeInTheDocument();
        expect(screen.getAllByRole('link', { name: /BillingPaket.list.editLabel/ })[0]).toHaveAttribute(
            'href',
            '/paket/p1/ubah',
        );
    });

    it('shows every limit field on the form', async () => {
        const props: FormProps = {
            plan: null,
            limits: { modules: null, applicants_per_year: 500, support_access: true },
            limitFields: FIELDS,
            periods: ['monthly', 'yearly', 'academic_year'],
            breadcrumbs: [],
        };
        await renderPage('Platform/Paket/Form', Form, { ...sharedProps(), ...props }, '/paket/baru');

        expect(screen.getByLabelText(/BillingPaket.limits.applicants_per_year/)).toHaveValue('500');
        expect(screen.getByRole('switch', { name: /BillingPaket.limits.support_access/ })).toBeChecked();
        expect(screen.getByRole('switch', { name: /BillingPaket.limits.all/ })).toBeChecked();
    });

    it('sends a blank count and "all" as no limit', () => {
        const values = planDefaults({
            plan: plan(),
            limits: { modules: ['tes'], applicants_per_year: null, support_access: false },
            limitFields: FIELDS,
        });
        expect(values.price).toBe('1500000');

        const payload = planPayload(FIELDS)({ ...values, all: { modules: true } });
        expect(payload.limits).toEqual({ modules: null, applicants_per_year: null, support_access: false });
        expect(payload.price).toBe('1500000');
    });
});
