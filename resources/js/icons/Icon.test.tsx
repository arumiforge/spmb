import { render, screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';

import { Icon } from './Icon';

describe('Icon', () => {
    it('is decorative without a label', () => {
        const { container } = render(<Icon name="tick-02" className="size-4" />);
        const svg = container.querySelector('svg');

        expect(svg).toHaveAttribute('aria-hidden', 'true');
        expect(svg).toHaveAttribute('data-icon', 'tick-02');
        expect(svg).toHaveClass('size-4');
        expect(svg?.querySelector('path')).toHaveAttribute('stroke', 'currentColor');
    });

    it('has an accessible name with a label and can mirror in RTL', () => {
        render(<Icon name="arrow-down-01-round" label="Buka" flipRtl />);

        expect(screen.getByRole('img', { name: 'Buka' })).toHaveClass('rtl:-scale-x-100');
    });

    it('renders other styles by their keyed name', () => {
        const { container } = render(<Icon name="dashboard-square-01:rounded-bulk" />);

        expect(container.querySelector('[opacity]')).not.toBeNull();
    });
});
