import { Link, usePage } from '@inertiajs/react';
import { type ReactNode, useEffect, useMemo, useState } from 'react';

import { Highlight, PageSearch } from '@/components/public/PageSearch';
import { EmptyState, FoldingCard, PageLayout } from '@/components/spmb';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import { highlight, htmlToText, matchesAll, queryWords, searchText } from '@/lib/page-search';
import type { SharedProps } from '@/types';

import type { GuidePart, PanduanPeranProps } from './types';

/** Colour of the words the page search marks (CSS Custom Highlight API). */
const HIGHLIGHT_STYLE = '::highlight(panduan-cari){background-color:var(--color-yellow-200);color:inherit}';

interface IndexedPart extends GuidePart {
    text: string;
}

function indexParts(parts: GuidePart[]): IndexedPart[] {
    return parts.map((part) => ({ ...part, text: searchText(part.title, htmlToText(part.html)) }));
}

/** Marks the query words inside the guide's HTML text nodes; skipped by browsers without the Highlight API. */
function useTextHighlight(words: string[]): void {
    useEffect(() => {
        const registry = (globalThis as { CSS?: { highlights?: Map<string, unknown> } }).CSS?.highlights;
        const HighlightCtor = (globalThis as { Highlight?: new (...ranges: Range[]) => unknown }).Highlight;

        if (registry === undefined || HighlightCtor === undefined) {
            return;
        }

        registry.delete('panduan-cari');

        if (words.length === 0) {
            return;
        }

        const ranges: Range[] = [];
        document.querySelectorAll<HTMLElement>('[data-guide-html]').forEach((root) => {
            const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
            for (let node = walker.nextNode(); node !== null; node = walker.nextNode()) {
                const text = (node.textContent ?? '').toLowerCase();
                for (const word of words) {
                    for (let at = text.indexOf(word); at !== -1; at = text.indexOf(word, at + word.length)) {
                        const range = document.createRange();
                        range.setStart(node, at);
                        range.setEnd(node, at + word.length);
                        ranges.push(range);
                    }
                }
            }
        });
        registry.set('panduan-cari', new HighlightCtor(...ranges));

        return () => {
            registry.delete('panduan-cari');
        };
    }, [words]);
}

function Part({ part, words }: { part: IndexedPart; words: string[] }) {
    return (
        <article id={part.id} className="scroll-mt-24">
            {part.title !== null && (
                <h3 className="mb-2 text-base font-semibold">
                    <Highlight segments={highlight(part.title, words)} />
                </h3>
            )}
            <div className="guide" data-guide-html dangerouslySetInnerHTML={{ __html: part.html }} />
        </article>
    );
}

/**
 * A role's guide (D-263): the role's intro, then one folding card per section of an enabled module, with a table
 * of contents and a search that hides the parts without every word and marks the words in the rest.
 */
export default function Peran() {
    const { intro, sections, breadcrumbs } = usePage<SharedProps & PanduanPeranProps>().props;
    const t = useT();
    const [value, setValue] = useState('');
    const words = useMemo(() => queryWords(value), [value]);
    const introParts = useMemo(() => indexParts(intro), [intro]);
    const chapters = useMemo(
        () => sections.map((section) => ({ ...section, parts: indexParts(section.parts) })),
        [sections],
    );

    useTextHighlight(words);

    useEffect(() => {
        const id = decodeURIComponent(window.location.hash.slice(1));
        const target = id === '' ? null : document.getElementById(id);
        if (target === null) {
            return;
        }
        const details = target.closest('details');
        if (details !== null) {
            details.open = true;
        }
        target.scrollIntoView?.({ block: 'start' });
    }, []);

    const visibleIntro = introParts.filter((part) => matchesAll(part.text, words));
    const visibleChapters = chapters
        .map((chapter) => ({ ...chapter, parts: chapter.parts.filter((part) => matchesAll(part.text, words)) }))
        .filter((chapter) => chapter.parts.length > 0);
    const count =
        words.length === 0 ? null : visibleIntro.length + visibleChapters.reduce((n, c) => n + c.parts.length, 0);
    const contents = [
        ...(visibleIntro.length > 0 ? [{ id: 'pengantar', label: t('Panduan.intro') }] : []),
        ...visibleChapters.map((chapter) => ({ id: chapter.key, label: chapter.title })),
    ];

    return (
        <PageLayout sections={contents} contentsLabel={t('Panduan.contents')}>
            <style>{HIGHLIGHT_STYLE}</style>
            <PageSearch
                value={value}
                onValueChange={setValue}
                label={t('Panduan.searchPage')}
                hint={t('Panduan.searchPageHint')}
                clearLabel={t('Panduan.clear')}
                count={count}
                found={(n) => t('Panduan.pageFound', [n])}
                none={t('Panduan.pageNone')}
                className="max-w-2xl"
            />

            {introParts.length === 0 && chapters.length === 0 && <EmptyState title={t('Panduan.empty')} />}

            {visibleIntro.length > 0 && (
                <FoldingCard id="pengantar" title={t('Panduan.intro')} icon="help-circle" remember={false}>
                    <div className="flex flex-col gap-6">
                        {visibleIntro.map((part) => (
                            <Part key={part.id} part={part} words={words} />
                        ))}
                    </div>
                </FoldingCard>
            )}

            {visibleChapters.map((chapter) => (
                <FoldingCard key={chapter.key} id={chapter.key} title={chapter.title} remember={false}>
                    <div className="flex flex-col gap-6">
                        {chapter.parts.map((part) => (
                            <Part key={part.id} part={part} words={words} />
                        ))}
                    </div>
                </FoldingCard>
            ))}

            <p>
                <Link
                    href={breadcrumbs[0]?.url ?? '/admin/panduan'}
                    className="text-sm font-medium text-primary underline-offset-4 hover:underline"
                >
                    {t('Panduan.back')}
                </Link>
            </p>
        </PageLayout>
    );
}

Peran.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
