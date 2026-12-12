import { render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { useState } from 'react';
import { renderToString } from 'react-dom/server';
import { describe, expect, it } from 'vitest';

import '@/components/spmb/test-dom';

import { highlight, queryWords } from '@/lib/page-search';

import { Highlight, PageSearch } from './PageSearch';

const texts = {
    label: 'Cari di panduan ini',
    hint: 'Ketik kata, misalnya "berkas"',
    clearLabel: 'Hapus pencarian',
    found: (n: number) => `${n} bagian cocok.`,
    none: 'Tidak ada bagian yang cocok.',
};

/** The page owns the query; this stand-in counts the words typed. */
function Harness({ initial = '' }: { initial?: string }) {
    const [value, setValue] = useState(initial);
    const words = queryWords(value);

    return (
        <PageSearch
            {...texts}
            value={value}
            onValueChange={setValue}
            count={words.length === 0 ? null : value.includes('x') ? 0 : words.length}
        />
    );
}

describe('PageSearch', () => {
    it('is a labelled search field with its hint and an empty live message', () => {
        render(<Harness />);

        const box = screen.getByRole('searchbox', { name: 'Cari di panduan ini' });
        expect(screen.getByRole('search')).toContainElement(box);
        expect(box).toHaveAccessibleDescription(/^Ketik kata, misalnya "berkas"/);
        expect(screen.getByRole('status')).toBeEmptyDOMElement();
        expect(screen.getByRole('status')).toHaveAttribute('aria-live', 'polite');
        expect(screen.queryByRole('button', { name: 'Hapus pencarian' })).not.toBeInTheDocument();
    });

    it('announces the number of matches, or that nothing matches', async () => {
        const user = userEvent.setup();
        render(<Harness />);

        await user.type(screen.getByRole('searchbox'), 'kartu berkas');
        expect(screen.getByRole('status')).toHaveTextContent('2 bagian cocok.');

        await user.type(screen.getByRole('searchbox'), ' x');
        expect(screen.getByRole('status')).toHaveTextContent('Tidak ada bagian yang cocok.');
    });

    it('clears with Escape or the clear button, keeping the focus in the field', async () => {
        const user = userEvent.setup();
        render(<Harness initial="kartu" />);

        const box = screen.getByRole('searchbox');
        await user.click(box);
        await user.keyboard('{Escape}');
        expect(box).toHaveValue('');
        expect(screen.getByRole('status')).toBeEmptyDOMElement();

        await user.type(box, 'berkas');
        await user.click(screen.getByRole('button', { name: 'Hapus pencarian' }));
        expect(box).toHaveValue('');
        expect(box).toHaveFocus();
    });

    it('renders on the server as a plain field', () => {
        const html = renderToString(<PageSearch {...texts} value="" onValueChange={() => {}} count={null} />);

        expect(html).toContain('type="search"');
        expect(html).toContain('Cari di panduan ini');
    });

    it('marks the matching parts of a title', () => {
        const { container } = render(
            <h2>
                <Highlight segments={highlight('Mengunggah berkas', queryWords('berkas'))} />
            </h2>,
        );

        expect(container.querySelector('h2')).toHaveTextContent('Mengunggah berkas');
        expect(container.querySelectorAll('mark')).toHaveLength(1);
        expect(container.querySelector('mark')).toHaveTextContent('berkas');
    });
});
