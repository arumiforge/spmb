import { render, screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';

import { Art } from './Art';
import { isSafeSvg, placeholderSvg } from './art-svg';
import { EmptyState } from './EmptyState';

describe('EmptyState', () => {
    it('shows the icon, title, description and action', () => {
        const { container } = render(
            <EmptyState
                icon="search-remove:rounded-bulk"
                title="Belum ada pendaftar"
                description="Pendaftar baru tampil di sini."
                action={<button type="button">Tambah pendaftar</button>}
            />,
        );

        expect(screen.getByText('Belum ada pendaftar')).toBeInTheDocument();
        expect(screen.getByText('Pendaftar baru tampil di sini.')).toBeInTheDocument();
        expect(screen.getByRole('button', { name: 'Tambah pendaftar' })).toBeInTheDocument();
        const icon = container.querySelector('[data-icon="search-remove:rounded-bulk"]');
        expect(icon).toHaveAttribute('aria-hidden', 'true');
        // D-070: no tinted background behind the icon.
        expect(icon?.parentElement?.className ?? '').not.toMatch(/\bbg-/);
    });

    it('shows art instead of the icon when given', () => {
        const { container } = render(<EmptyState art={placeholderSvg} title="Kosong" />);

        expect(container.querySelector('[data-slot="art"] svg.iso-placeholder')).not.toBeNull();
        expect(container.querySelector('[data-icon]')).toBeNull();
    });
});

describe('Art', () => {
    it('inlines the SVG and hides decorative art from screen readers', () => {
        const { container } = render(<Art size="sm" />);
        const wrapper = container.querySelector('[data-slot="art"]');

        expect(wrapper).toHaveAttribute('aria-hidden', 'true');
        expect(wrapper?.className).toContain('w-28');
        expect(wrapper?.querySelector('svg')).not.toBeNull();
    });

    it('labels meaningful art', () => {
        render(<Art label="Gedung sekolah" />);

        expect(screen.getByRole('img', { name: 'Gedung sekolah' })).toBeInTheDocument();
    });

    it('refuses markup that is not a plain SVG', () => {
        expect(isSafeSvg(placeholderSvg)).toBe(true);
        expect(isSafeSvg('<div>hi</div>')).toBe(false);
        expect(isSafeSvg('<svg><script>alert(1)</script></svg>')).toBe(false);
        expect(isSafeSvg('<svg onload="alert(1)"></svg>')).toBe(false);
        expect(isSafeSvg('<svg><a href="javascript:alert(1)"></a></svg>')).toBe(false);

        const { container } = render(<Art svg='<svg onload="x()"></svg>' />);
        expect(container.innerHTML).toBe('');
    });
});
