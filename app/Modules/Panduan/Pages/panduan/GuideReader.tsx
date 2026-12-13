import { type ReactNode, useMemo, useRef, useState } from 'react';

import { Highlight, PageSearch } from '@/components/public/PageSearch';
import { EmptyState } from '@/components/spmb/EmptyState';
// Shared with Tanya Jawab; a candidate for resources/js/hooks.
import { useActiveSection } from '@/hooks/use-active-section';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';
import { highlight, queryWords } from '@/lib/page-search';
import { cn } from '@/lib/utils';

import { filterSections, indexSections } from './filter';
import { GuideContents } from './GuideContents';
import { guideProse } from './prose';
import type { GuideSection } from './types';

interface GuideReaderProps {
    sections: GuideSection[];
    /** Text before the first heading (may be ''). */
    intro: string;
    /** More navigation under the contents (other guides), or nothing. */
    aside?: ReactNode;
    /** Shown under the text (the committee's WhatsApp), or nothing. */
    footer?: ReactNode;
    /** Classes that place the contents column while it sticks (under the page header). */
    stickyClassName?: string;
}

/**
 * The body of a guide page, shared by the public guide (/panduan/<halaman>) and the staff guides in the dashboard
 * (/admin/panduan/<peran>, D-097): a contents list (sticky beside the text from lg, folded on phones), an in-page
 * search over the sections, and the sections themselves. The section HTML comes from the trusted Markdown files
 * in the repository (GuideBuilder).
 */
export function GuideReader({
    sections,
    intro,
    aside,
    footer,
    stickyClassName = 'lg:top-24 lg:max-h-[calc(100dvh-7rem)]',
}: GuideReaderProps) {
    const t = useT();
    const [query, setQuery] = useState('');
    const phoneContents = useRef<HTMLDetailsElement>(null);

    const index = useMemo(() => indexSections(sections), [sections]);
    const words = useMemo(() => queryWords(query), [query]);
    const searching = words.length > 0;
    const shown = useMemo(() => (searching ? filterSections(index, words) : null), [index, words, searching]);
    const active = useActiveSection(useMemo(() => sections.map((section) => section.id), [sections]));

    const hasContent = sections.length > 0 || intro !== '';
    const hasAside = sections.length > 0 || Boolean(aside);

    return (
        <div className={cn('grid gap-8', hasAside && 'lg:grid-cols-[16rem_minmax(0,1fr)] lg:gap-12')}>
            {hasAside && (
                <aside
                    className={cn('flex flex-col gap-6 lg:sticky lg:self-start lg:overflow-y-auto', stickyClassName)}
                >
                    {sections.length > 0 && (
                        <>
                            {/* Phones and tablets: folded, so the text starts near the top. */}
                            <details
                                ref={phoneContents}
                                className="group rounded-xl border bg-card lg:hidden"
                                data-testid="guide-contents-phone"
                            >
                                <summary className="flex min-h-11 cursor-pointer list-none items-center gap-2 rounded-xl px-4 py-2 font-medium outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50 [&::-webkit-details-marker]:hidden">
                                    <Icon name="menu-01" className="size-5 text-muted-foreground" />
                                    <span className="flex-1">{t('Panduan.contents')}</span>
                                    <Icon
                                        name="arrow-down-01-round"
                                        className="size-5 text-muted-foreground group-open:rotate-180 motion-safe:transition-transform"
                                    />
                                </summary>
                                <nav aria-label={t('Panduan.contents')} className="px-1 pb-2">
                                    <GuideContents
                                        sections={sections}
                                        shown={shown}
                                        active={active}
                                        onNavigate={() => phoneContents.current?.removeAttribute('open')}
                                    />
                                </nav>
                            </details>
                            {/* From lg: beside the text, the section in view highlighted. */}
                            <nav aria-labelledby="daftar-isi" className="hidden lg:block" data-testid="guide-contents">
                                <h2 id="daftar-isi" className="mb-2 px-3 text-sm font-semibold text-muted-foreground">
                                    {t('Panduan.contents')}
                                </h2>
                                <GuideContents sections={sections} shown={shown} active={active} />
                            </nav>
                        </>
                    )}
                    {aside}
                </aside>
            )}

            <div className="flex min-w-0 flex-col gap-8">
                {sections.length > 0 && (
                    <PageSearch
                        value={query}
                        onValueChange={setQuery}
                        label={t('Panduan.searchLabel')}
                        hint={t('Panduan.searchHint')}
                        clearLabel={t('Panduan.searchClear')}
                        count={shown === null ? null : shown.size}
                        found={(n) => t('Panduan.searchFound', { n, 0: n })}
                        none={t('Panduan.searchNone')}
                    />
                )}

                {hasContent ? (
                    <div className="flex flex-col gap-10" data-testid="guide-text">
                        {intro !== '' && (
                            <div
                                className={guideProse}
                                hidden={searching}
                                data-testid="guide-intro"
                                dangerouslySetInnerHTML={{ __html: intro }}
                            />
                        )}
                        {sections.map((section) => (
                            <section
                                key={section.id}
                                id={section.id}
                                aria-labelledby={`${section.id}-judul`}
                                className="scroll-mt-24"
                                hidden={shown !== null && !shown.has(section.id)}
                            >
                                <h2
                                    id={`${section.id}-judul`}
                                    className="mb-4 text-xl font-semibold tracking-tight text-balance sm:text-2xl"
                                >
                                    <Highlight segments={highlight(section.title, words)} />
                                </h2>
                                <div className={guideProse} dangerouslySetInnerHTML={{ __html: section.html }} />
                            </section>
                        ))}
                    </div>
                ) : (
                    <EmptyState
                        icon="book-open-01"
                        className="rounded-xl border bg-card"
                        title={t('Panduan.empty')}
                        data-testid="guide-empty"
                    />
                )}

                {footer}
            </div>
        </div>
    );
}
