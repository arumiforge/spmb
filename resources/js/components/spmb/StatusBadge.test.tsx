import { render, screen } from '@testing-library/react';
import { afterEach, describe, expect, it, vi } from 'vitest';

import { statusTone } from './status';
import { StatusBadge } from './StatusBadge';
import { resetPage, setPage } from './test-inertia';

vi.mock('@inertiajs/react', () => import('./test-inertia'));

afterEach(() => resetPage());

describe('StatusBadge', () => {
    it('shows the label from the Status translations with its tone', () => {
        setPage({ props: { t: { Status: { document: { invalid: 'Perlu diganti' } } } } });
        render(<StatusBadge group="document" status="invalid" />);

        const badge = screen.getByText('Perlu diganti');
        expect(badge).toHaveAttribute('data-tone', 'danger');
    });

    it('falls back to the label prop when the translations are not loaded', () => {
        render(<StatusBadge group="test" status="present" label="Hadir" />);

        expect(screen.getByText('Hadir')).toHaveAttribute('data-tone', 'success');
    });

    it('shows unknown codes as they are, in the neutral tone', () => {
        render(<StatusBadge group="applicant" status="mystery" />);

        expect(screen.getByText('mystery')).toHaveAttribute('data-tone', 'neutral');
        expect(statusTone('nope', 'x')).toBe('neutral');
    });

    it('lets the caller override the tone', () => {
        render(<StatusBadge group="method" status="online" tone="info" />);

        expect(screen.getByText('online')).toHaveAttribute('data-tone', 'info');
    });
});
