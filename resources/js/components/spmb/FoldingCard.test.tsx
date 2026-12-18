import { fireEvent, render, screen, waitFor } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, describe, expect, it, vi } from 'vitest';

import { FoldingCard, FoldingControls, SettingsSection } from './FoldingCard';
import { resetPage, setPage } from './test-inertia';

vi.mock('@inertiajs/react', () => import('./test-inertia'));

/** The key the previous system used, so visitors keep their folded cards. */
const foldingStorageKey = (id: string, path: string) => `lipatan:${path}:${id}`;

const card = (name: string) => screen.getByRole('group', { name }) as HTMLDetailsElement;

describe('FoldingCard', () => {
    afterEach(() => {
        resetPage();
        window.localStorage.clear();
    });

    it('renders an open card with its title, intro and content', () => {
        render(
            <FoldingCard id="identitas" title="Identitas sekolah" intro="Nama dan alamat." icon="school">
                <p>Isi kartu</p>
            </FoldingCard>,
        );

        const details = card('Identitas sekolah');
        expect(details).toHaveAttribute('id', 'identitas');
        expect(details.open).toBe(true);
        expect(screen.getByRole('heading', { level: 2, name: 'Identitas sekolah' })).toBeInTheDocument();
        expect(screen.getByText('Nama dan alamat.')).toBeInTheDocument();
        expect(screen.getByText('Isi kartu')).toBeInTheDocument();
    });

    it('folds and unfolds with the keyboard and remembers the choice', async () => {
        const user = userEvent.setup();
        render(
            <FoldingCard id="kontak" title="Kontak">
                <p>Isi</p>
            </FoldingCard>,
        );
        const details = card('Kontak');
        const summary = details.querySelector('summary') as HTMLElement;

        await user.tab();
        expect(summary).toHaveFocus();

        // Browsers turn Enter and Space on a <summary> into a click; jsdom does not, so the test sends that click.
        await user.keyboard('{Enter}');
        if (details.open) {
            fireEvent.click(summary);
        }
        await waitFor(() => expect(details.open).toBe(false));
        await waitFor(() =>
            expect(window.localStorage.getItem(foldingStorageKey('kontak', window.location.pathname))).toBe('0'),
        );

        await user.keyboard(' ');
        if (!details.open) {
            fireEvent.click(summary);
        }
        await waitFor(() => expect(details.open).toBe(true));
    });

    it('restores the remembered state but opens when a field has an error', () => {
        window.localStorage.setItem(foldingStorageKey('a', window.location.pathname), '0');
        window.localStorage.setItem(foldingStorageKey('b', window.location.pathname), '0');
        render(
            <>
                <FoldingCard id="a" title="Kartu A">
                    <input aria-label="Nama" />
                </FoldingCard>
                <FoldingCard id="b" title="Kartu B">
                    <input aria-label="Email" aria-invalid="true" />
                </FoldingCard>
            </>,
        );

        expect(card('Kartu A').open).toBe(false);
        expect(card('Kartu B').open).toBe(true);
    });

    it('opens when the browser rejects a field inside, or the error prop turns on', () => {
        const { rerender } = render(
            <FoldingCard id="c" title="Kartu C" defaultOpen={false}>
                <input aria-label="Wajib" required />
            </FoldingCard>,
        );
        const details = card('Kartu C');
        expect(details.open).toBe(false);

        fireEvent.invalid(screen.getByLabelText('Wajib'));
        expect(details.open).toBe(true);

        details.open = false;
        rerender(
            <FoldingCard id="c" title="Kartu C" defaultOpen={false} error>
                <input aria-label="Wajib" required />
            </FoldingCard>,
        );
        expect(details.open).toBe(true);
        expect(details).toHaveAttribute('data-error', 'true');
    });

    it('asks charts inside to measure again when it opens', async () => {
        const resize = vi.fn();
        window.addEventListener('resize', resize);
        render(
            <FoldingCard id="grafik" title="Grafik" defaultOpen={false}>
                <div data-chart="" />
            </FoldingCard>,
        );

        card('Grafik').open = true;
        await waitFor(() => expect(resize).toHaveBeenCalled());
        window.removeEventListener('resize', resize);
    });

    it('opens and closes every card in its scope with the fold buttons', async () => {
        const user = userEvent.setup();
        setPage({ props: { t: { Kit: { fold: { openAll: 'Open all' } } } } });
        render(
            <div data-folding-scope="">
                <FoldingControls />
                <SettingsSection id="satu" title="Satu">
                    <p>1</p>
                </SettingsSection>
                <SettingsSection id="dua" title="Dua" defaultOpen={false}>
                    <p>2</p>
                </SettingsSection>
            </div>,
        );

        await user.click(screen.getByRole('button', { name: 'Tutup semua' }));
        expect(card('Satu').open).toBe(false);
        expect(card('Dua').open).toBe(false);

        // The page's Kit translation wins over the Indonesian default.
        await user.click(screen.getByRole('button', { name: 'Open all' }));
        expect(card('Satu').open).toBe(true);
        expect(card('Dua').open).toBe(true);
    });
});
