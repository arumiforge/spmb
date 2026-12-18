import { render, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, describe, expect, it, vi } from 'vitest';

import { Stepper } from './Stepper';
import { resetPage } from './test-inertia';

vi.mock('@inertiajs/react', () => import('./test-inertia'));

const steps = [
    { id: 'data-diri', title: 'Data diri' },
    { id: 'orang-tua', title: 'Data orang tua', short: 'Orang tua', error: true },
    { id: 'berkas', title: 'Unggah berkas' },
    { id: 'periksa', title: 'Periksa lagi' },
];

describe('Stepper', () => {
    afterEach(() => resetPage());

    it('marks the current step and the steps before it as done', () => {
        const { container } = render(<Stepper steps={steps} current={2} label="Langkah pendaftaran" />);

        const nav = screen.getByRole('navigation', { name: 'Langkah pendaftaran' });
        const items = within(nav).getAllByRole('listitem');
        expect(items.map((item) => item.dataset.state)).toEqual(['done', 'done', 'current', 'upcoming']);
        expect(items[2]).toHaveClass('stepper-item', 'is-current');
        expect(items[1]).toHaveClass('has-error');

        const current = container.querySelector('[aria-current="step"]');
        expect(current).toHaveTextContent('3Unggah berkas, langkah sekarang');
        expect(items[0]).toHaveTextContent('1Data diri, sudah diisi');
        expect(items[1]).toHaveTextContent('2Orang tua, ada isian yang perlu diperbaiki');
        expect(items[3]).toHaveTextContent('4Periksa lagi, belum diisi');
    });

    it('shows the phone counter and progress for the current step', () => {
        const { container } = render(<Stepper steps={steps} current={1} label="Langkah" />);

        expect(container.querySelector('.stepper-summary')).toHaveTextContent('Langkah 2 dari 4·Data orang tua');
        expect(screen.getByRole('navigation')).toHaveStyle({ '--stepper-progress': '50%' });
    });

    it('lets the visitor go back to a step already done', async () => {
        const user = userEvent.setup();
        const onSelect = vi.fn();
        render(<Stepper steps={steps} current={2} label="Langkah" onSelect={onSelect} />);

        const links = screen.getAllByRole('link');
        expect(links).toHaveLength(2);
        const [first] = links;
        if (!first) throw new Error('no link');
        await user.click(first);
        expect(onSelect).toHaveBeenCalledWith(0);
    });
});
