import { render, screen, within } from '@testing-library/react';
import { afterEach, describe, expect, it, vi } from 'vitest';

import { resetPage } from './test-inertia';
import { Timeline } from './Timeline';

vi.mock('@inertiajs/react', () => import('./test-inertia'));

const items = [
    { title: 'Isi formulir', content: 'Isi data diri secara daring.' },
    { title: 'Unggah berkas', content: 'Foto akta dan kartu keluarga.' },
    { title: 'Tunggu hasil', content: 'Hasil diumumkan di laman ini.' },
];

describe('Timeline', () => {
    afterEach(() => resetPage());

    it('lists the steps in order with numbered circles', () => {
        render(<Timeline items={items} />);

        const list = screen.getByRole('list');
        expect(list.tagName).toBe('OL');
        const entries = within(list).getAllByRole('listitem');
        expect(entries.map((entry) => entry.querySelector('.step-circle')?.textContent)).toEqual(['1', '2', '3']);
        expect(
            within(list)
                .getAllByRole('heading', { level: 3 })
                .map((heading) => heading.textContent),
        ).toEqual(['Langkah 1: Isi formulir', 'Langkah 2: Unggah berkas', 'Langkah 3: Tunggu hasil']);
        expect(screen.getByText('Foto akta dan kartu keluarga.')).toBeInTheDocument();
    });

    it('sets the horizontal layout, columns and card look', () => {
        render(<Timeline items={items} horizontal columns={3} cards heading="h2" />);

        const list = screen.getByRole('list');
        expect(list).toHaveClass('timeline', 'timeline-horizontal');
        expect(list).toHaveStyle({ '--timeline-columns': '3' });
        expect(screen.getAllByText('Langkah 2')).toHaveLength(1);
        expect(screen.getAllByRole('heading', { level: 2 })).toHaveLength(3);
    });

    it('has a compact version', () => {
        render(<Timeline items={items.slice(0, 2)} compact />);

        expect(screen.getByRole('list')).toHaveClass('timeline-compact');
    });
});
