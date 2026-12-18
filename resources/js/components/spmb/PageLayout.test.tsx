import { act, render, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import { FoldingCard } from './FoldingCard';
import { PageLayout } from './PageLayout';
import './test-dom';
import { resetPage } from './test-inertia';

vi.mock('@inertiajs/react', () => import('./test-inertia'));

/** IntersectionObserver double: the test decides which sections are in view. */
let observe: ((entries: Array<{ target: Element; isIntersecting: boolean }>) => void) | null = null;

class ObserverStub {
    constructor(callback: (entries: Array<{ target: Element; isIntersecting: boolean }>) => void) {
        observe = callback;
    }
    observe() {}
    unobserve() {}
    disconnect() {}
}

const sections = [
    { id: 'identitas', label: 'Identitas' },
    { id: 'kontak', label: 'Kontak', error: true },
    { id: 'jadwal', label: 'Jadwal' },
];

function renderPage() {
    return render(
        <form id="pengaturan">
            <PageLayout sections={sections} save={{ form: 'pengaturan' }}>
                {sections.map((section) => (
                    <FoldingCard key={section.id} id={section.id} title={section.label} defaultOpen={false}>
                        <p>Isi {section.label}</p>
                    </FoldingCard>
                ))}
            </PageLayout>
        </form>,
    );
}

/** The rail beside the content (shown from 2xl); the phone list holds the same links. */
const rail = () => within(document.querySelector('[data-slot="page-contents"]') as HTMLElement);

describe('PageLayout', () => {
    beforeEach(() => {
        vi.stubGlobal('IntersectionObserver', ObserverStub);
    });

    afterEach(() => {
        resetPage();
        observe = null;
        vi.unstubAllGlobals();
        window.localStorage.clear();
    });

    it('lists the sections in "Isi halaman" with an error dot and the save button', () => {
        renderPage();

        const nav = rail().getByRole('navigation', { name: 'Isi halaman' });
        const links = within(nav).getAllByRole('link');
        expect(links.map((link) => link.textContent)).toEqual(['Identitas', 'Kontak', 'Jadwal']);
        expect(links[0]).toHaveAttribute('href', '#identitas');
        expect(
            within(within(nav).getByRole('link', { name: /Kontak/ })).getByRole('img', {
                name: 'ada isian yang perlu diperbaiki',
            }),
        ).toBeInTheDocument();
        expect(rail().getByRole('button', { name: 'Simpan' })).toHaveAttribute('form', 'pengaturan');
        // The same list folds open above the content on smaller screens.
        expect(screen.getAllByRole('navigation', { name: 'Isi halaman' })).toHaveLength(2);
    });

    it('marks the section in view as the current item', () => {
        renderPage();

        act(() =>
            observe?.([
                { target: document.getElementById('kontak') as Element, isIntersecting: true },
                { target: document.getElementById('jadwal') as Element, isIntersecting: true },
            ]),
        );

        const current = rail()
            .getAllByRole('link')
            .filter((link) => link.getAttribute('aria-current') === 'true');
        expect(current.map((link) => link.textContent)).toEqual(['Kontak']);
    });

    it('opens the folded section, focuses it and keeps the history state when a link is used', async () => {
        const user = userEvent.setup();
        window.history.replaceState({ page: 'inertia' }, '');
        renderPage();

        await user.click(rail().getByRole('link', { name: 'Jadwal' }));

        const jadwal = document.getElementById('jadwal') as HTMLDetailsElement;
        expect(jadwal.open).toBe(true);
        expect(jadwal.querySelector('summary')).toHaveFocus();
        expect(window.location.hash).toBe('#jadwal');
        expect(window.history.state).toEqual({ page: 'inertia' });
    });

    it('shows a plain column without the list for fewer than two sections', () => {
        render(
            <PageLayout sections={[{ id: 'satu', label: 'Satu' }]}>
                <p>Isi</p>
            </PageLayout>,
        );

        expect(screen.queryByRole('navigation')).not.toBeInTheDocument();
        expect(screen.getByText('Isi')).toBeInTheDocument();
    });
});
